<?php

namespace App\Support;

use App\Models\Classe;
use App\Models\GradeUserClasseSubjectTerm;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SchoolAccounts
{
    public static function records(string $role): Builder
    {
        return User::where(function (Builder $query) use ($role) {
            $query->where('role', $role)->orWhere(function (Builder $archived) use ($role) {
                $archived->where('role', 'archived')->where(function (Builder $known) use ($role) {
                    $known->whereExists(fn ($archive) => $archive->from('account_archives')->selectRaw('1')
                        ->whereColumn('account_archives.userID', 'users.userID')->where('previous_role', $role));
                    $known->orWhere(function (Builder $legacy) use ($role) {
                        $legacy->whereNotExists(fn ($archive) => $archive->from('account_archives')->selectRaw('1')
                            ->whereColumn('account_archives.userID', 'users.userID'));
                        $legacy->where(function (Builder $evidence) use ($role) {
                            $evidence->whereExists(fn ($links) => $links->from('grade_user_classe_subject_terms')->selectRaw('1')
                                ->whereColumn('grade_user_classe_subject_terms.userID', 'users.userID')->where('role', $role));
                            if ($role === 'student') {
                                $evidence->orWhereHas('enrollments');
                            }
                        })->whereNotExists(fn ($links) => $links->from('grade_user_classe_subject_terms')->selectRaw('1')
                            ->whereColumn('grade_user_classe_subject_terms.userID', 'users.userID')
                            ->where('role', $role === 'student' ? 'teacher' : 'student'));
                        if ($role === 'teacher') {
                            $legacy->whereDoesntHave('enrollments');
                        }
                    });
                });
            });
        });
    }

    public static function update(User $account, string $role, array $fields): void
    {
        AcademicWrite::transaction(function () use ($account, $role, $fields) {
            $locked = User::whereKey($account->getKey())->where('role', $role)->lockForUpdate()->firstOrFail();
            $locked->fill($fields);
            if ($locked->isDirty('email')) {
                $locked->email_verified_at = null;
            }
            $locked->save();
        });
    }

    public static function remove(User $account, string $role, bool $archiveOnly): void
    {
        AcademicWrite::transaction(function () use ($account, $role, $archiveOnly) {
            $yearId = AcademicCalendar::lock();
            $locked = User::whereKey($account->getKey())->where('role', $role)->lockForUpdate()->firstOrFail();
            $gradeLinks = GradeUserClasseSubjectTerm::where('userID', $locked->getKey());
            $mustArchive = $archiveOnly || $locked->enrollments()->exists() || $gradeLinks->exists()
                || DB::table('account_archives')->where('userID', $locked->getKey())->exists()
                || DB::table('teacher_year_assignments')->where('userID', $locked->getKey())->exists();
            $class = null;

            if ($role === 'student') {
                $enrollment = $locked->enrollments()->where('is_current', true)->lockForUpdate()->first();
                $class = Classe::whereKey($enrollment?->classeID ?? $locked->classeID)->lockForUpdate()->first();
                if ($archiveOnly && $class && ! $enrollment && $yearId === null) {
                    $enrollment = $locked->enrollments()->create(['classeID' => $class->getKey(), 'source' => 'legacy_snapshot']);
                }
                $enrollment?->update(['is_current' => false, 'ended_at' => now()]);
            } elseif ($mustArchive) {
                TeacherAssignments::revoke($locked, $yearId);
            }

            if ($mustArchive) {
                DB::table('account_archives')->updateOrInsert(['userID' => $locked->getKey()], [
                    'previous_role' => $role, 'archived_at' => now(), 'reactivated_at' => null, 'session_version' => null,
                ]);
                $locked->fill(['role' => 'archived', 'classeID' => null]);
                $locked->setRememberToken(null);
                $locked->save();
                DB::table('password_reset_tokens')->where('email', $locked->email)->delete();
            } else {
                $locked->delete();
            }

            if ($class) {
                $class->update(['nbrStud' => StudentMembership::members($class, $yearId)->count()]);
            }
        });
    }

    public static function reactivate(User $account, string $role, string $password): void
    {
        AcademicWrite::transaction(function () use ($account, $role, $password) {
            $yearId = AcademicCalendar::lock();
            $locked = self::records($role)->whereKey($account->getKey())->where('role', 'archived')->lockForUpdate()->firstOrFail();
            if (password_verify($password, $locked->getAuthPassword())) {
                throw ValidationException::withMessages(['password' => 'Choose a password different from the archived password.']);
            }

            if ($role === 'teacher') {
                // Older archives may still have live legacy assignments awaiting explicit review.
                TeacherAssignments::revoke($locked, null);
                if ($yearId !== null) {
                    TeacherAssignments::revoke($locked, $yearId);
                }
            }
            $locked->fill(['role' => $role, 'classeID' => null, 'password' => $password]);
            $locked->setRememberToken(null);
            $locked->save();
            DB::table('password_reset_tokens')->where('email', $locked->email)->delete();
            DB::table('account_archives')->updateOrInsert(['userID' => $locked->getKey()], [
                'previous_role' => $role, 'reactivated_at' => now(), 'session_version' => (string) Str::uuid(),
            ]);
        });
    }

    public static function sessionVersion(User $user): ?string
    {
        return DB::table('account_archives')->where('userID', $user->getKey())->value('session_version');
    }
}
