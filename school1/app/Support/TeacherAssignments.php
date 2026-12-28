<?php

namespace App\Support;

use App\Models\Classe;
use App\Models\ClasseTeacher;
use App\Models\Subject;
use App\Models\SubjectTeacher;
use App\Models\SubjectTeacherClasse;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeacherAssignments
{
    public static function forYear(?int $yearId): Builder
    {
        return $yearId === null
            ? DB::table('subject_teacher_classes')
            : DB::table('teacher_year_assignments')->where('academicYearID', $yearId)->whereNull('removed_at');
    }

    public static function carryForward(?int $from, int $to): void
    {
        DB::table('teacher_year_assignments')->insertUsing(
            ['academicYearID', 'userID', 'classeID', 'subjectID'],
            self::forYear($from)->whereIn('userID', User::where('role', 'teacher')->select('userID'))
                ->selectRaw('? as academicYearID', [$to])->addSelect('userID', 'classeID', 'subjectID'),
        );
    }

    public static function eligible(Classe $class, Subject $subject): bool
    {
        return $subject->certificateDepartments()->whereKey($class->certificateDepartmentID)->exists();
    }

    public static function grant(User $teacher, Classe $class, Subject $subject, ?int $yearId): void
    {
        if (! self::eligible($class, $subject)) {
            throw ValidationException::withMessages(['subjectID' => 'This subject is outside the class curriculum.']);
        }
        $pair = ['userID' => $teacher->getKey(), 'classeID' => $class->getKey(), 'subjectID' => $subject->getKey()];
        if (self::forYear($yearId)->where($pair)->exists()) {
            throw ValidationException::withMessages(['subjectID' => 'This class and subject are already assigned.']);
        }

        if ($yearId !== null) {
            DB::table('teacher_year_assignments')->insert($pair + [
                'academicYearID' => $yearId, 'created_at' => now(), 'updated_at' => now(),
            ]);

            return;
        }

        SubjectTeacherClasse::create($pair);
        ClasseTeacher::firstOrCreate(['userID' => $teacher->getKey(), 'classeID' => $class->getKey()]);
        SubjectTeacher::firstOrCreate(['userID' => $teacher->getKey(), 'subjectID' => $subject->getKey()]);
    }

    public static function revoke(User $teacher, ?int $yearId, array $pair = []): void
    {
        $active = self::forYear($yearId)->where('userID', $teacher->getKey());
        if ($yearId !== null) {
            (clone $active)->where($pair)->update(['removed_at' => now(), 'updated_at' => now()]);

            return;
        }

        (clone $active)->where($pair)->delete();
        DB::table('classe_teachers')->where('userID', $teacher->getKey())
            ->whereNotIn('classeID', (clone $active)->select('classeID'))->delete();
        DB::table('subject_teachers')->where('userID', $teacher->getKey())
            ->whereNotIn('subjectID', (clone $active)->select('subjectID'))->delete();
    }
}
