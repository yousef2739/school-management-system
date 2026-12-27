<?php

namespace App\Support;

use App\Models\Classe;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class StudentMembership
{
    public static function members(Classe $classe, ?int $yearId): Builder
    {
        $query = User::where('role', 'student');

        return $yearId === null
            ? $query->where('classeID', $classe->getKey())
            : $query->whereHas('enrollments', fn (Builder $enrollments) => $enrollments
                ->where('classeID', $classe->getKey())->where('academicYearID', $yearId)->where('is_current', true));
    }

    public static function start(User $student, Classe $classe, ?int $yearId): StudentEnrollment
    {
        return $student->enrollments()->create([
            'classeID' => $classe->getKey(),
            'academicYearID' => $yearId,
            'is_current' => true,
            'started_at' => now(),
        ]);
    }

    public static function transfer(User $student, int $classId, int $expectedYearId, ?int $expectedEnrollment = null): void
    {
        AcademicWrite::transaction(function () use ($student, $classId, $expectedYearId, $expectedEnrollment) {
            $yearId = AcademicCalendar::lock();
            if ($yearId !== $expectedYearId) {
                throw ValidationException::withMessages(['classeID' => 'The active year changed. Reload the enrollment page and try again.']);
            }

            $student = User::whereKey($student->getKey())->where('role', 'student')->lockForUpdate()->firstOrFail();
            $previous = $student->enrollments()->where('is_current', true)->lockForUpdate()->first();
            if ($expectedEnrollment !== null && ($previous?->getKey() ?? 0) !== $expectedEnrollment) {
                throw ValidationException::withMessages(['classeID' => 'The enrollment changed. Reload the enrollment page before transferring.']);
            }
            if ($previous?->academicYearID === $yearId && (int) $previous->classeID === $classId) {
                return;
            }

            $classIds = array_filter([$classId, $previous?->classeID, $student->classeID]);
            $classes = Classe::whereKey($classIds)->orderBy('classeID')->lockForUpdate()->get();
            $destination = $classes->findOrFail($classId);
            if (self::members($destination, $yearId)->count() >= $destination->maxNbrStud) {
                throw ValidationException::withMessages(['classeID' => 'This class is full for the active academic year.']);
            }

            $previous?->update(['is_current' => false, 'ended_at' => now()]);
            self::start($student, $destination, $yearId);
            $student->update(['classeID' => $classId]);

            foreach ($classes as $classe) {
                $classe->update(['nbrStud' => self::members($classe, $yearId)->count()]);
            }
        });
    }

    public static function withdraw(User $student, int $expectedYearId, int $expectedEnrollmentId): void
    {
        AcademicWrite::transaction(function () use ($student, $expectedYearId, $expectedEnrollmentId) {
            $yearId = AcademicCalendar::lock();
            $locked = User::whereKey($student->getKey())->where('role', 'student')->lockForUpdate()->firstOrFail();
            $enrollment = $locked->enrollments()->where('is_current', true)->where('academicYearID', $yearId)->lockForUpdate()->first();
            if ($yearId !== $expectedYearId || $enrollment?->getKey() !== $expectedEnrollmentId) {
                throw ValidationException::withMessages(['classeID' => 'The enrollment changed. Reload before withdrawing the student.']);
            }
            $class = Classe::whereKey($enrollment->classeID)->lockForUpdate()->firstOrFail();
            $enrollment->update(['is_current' => false, 'ended_at' => now()]);
            $locked->update(['classeID' => null]);
            $class->update(['nbrStud' => self::members($class, $yearId)->count()]);
        });
    }
}
