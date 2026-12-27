<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Grade;
use App\Models\GradeUserClasseSubjectTerm;
use App\Models\Subject;
use App\Models\SubjectTeacherClasse;
use App\Models\User;
use App\Support\AcademicCalendar;
use App\Support\AcademicWrite;
use App\Support\StudentMembership;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeacherPageController extends Controller
{
    public function teacher(Request $request)
    {
        return view('teacher.index', ['classes' => $request->user()->classes]);
    }

    public function classe(Request $request, Classe $classe, Subject $subject)
    {
        $this->authorizeClassSubject($request->user(), $classe, $subject);

        $yearId = AcademicCalendar::activeYearId();
        $term = AcademicCalendar::termsFor($yearId)->where('active', 'yes')->first();
        $gradeStudents = $term
            ? GradeUserClasseSubjectTerm::query()
                ->join('grades', 'grades.gradeID', '=', 'grade_user_classe_subject_terms.gradeID')
                ->where([
                    'classeID' => $classe->getKey(),
                    'subjectID' => $subject->getKey(),
                    'termID' => $term->getKey(),
                    'role' => 'student',
                ])->pluck('grades.grade', 'userID')
            : collect();

        return view('teacher.classe', [
            'classe' => $classe,
            'subject' => $subject,
            'students' => StudentMembership::members($classe, $yearId)->get(),
            'term' => $term,
            'gradeStudents' => $gradeStudents,
        ]);
    }

    public function addGrade(Request $request, User $student, Classe $classe, Subject $subject)
    {
        $teacher = $request->user();
        $this->authorizeClassSubject($teacher, $classe, $subject);

        $fields = $request->validate([
            'grade' => ['required', 'integer', 'between:0,100'],
            'termID' => ['required', 'integer'],
        ]);

        AcademicWrite::transaction(function () use ($student, $classe, $subject, $teacher, $fields) {
            $yearId = AcademicCalendar::lock();
            abort_unless(
                User::whereKey($teacher->getKey())->where('role', 'teacher')->sharedLock()->first(),
                403,
            );

            $enrolledStudent = User::whereKey($student->getKey())->where('role', 'student')->lockForUpdate()->first();
            abort_unless($enrolledStudent, 403);
            $enrollment = $enrolledStudent->enrollments()->where('is_current', true)
                ->where('academicYearID', $yearId)->where('classeID', $classe->getKey())->lockForUpdate()->first();
            abort_unless($yearId === null ? (int) $enrolledStudent->classeID === $classe->getKey() : $enrollment !== null, 403);

            $term = AcademicCalendar::termsFor($yearId)->whereKey($fields['termID'])->where('active', 'yes')->sharedLock()->first();
            if (! $term) {
                throw ValidationException::withMessages(['termID' => 'Select an active academic term.']);
            }

            $context = [
                'classeID' => $classe->getKey(),
                'subjectID' => $subject->getKey(),
                'termID' => $term->getKey(),
            ];

            $studentLink = $context + ['userID' => $enrolledStudent->getKey(), 'role' => 'student'];
            if (GradeUserClasseSubjectTerm::where($studentLink)->exists()) {
                throw ValidationException::withMessages(['grade' => 'A grade already exists for this student, subject, and term.']);
            }

            $grade = Grade::create(['grade' => $fields['grade']]);
            GradeUserClasseSubjectTerm::create($studentLink + ['gradeID' => $grade->getKey()]);
            GradeUserClasseSubjectTerm::create($context + [
                'gradeID' => $grade->getKey(),
                'userID' => $teacher->getKey(),
                'role' => 'teacher',
            ]);
            if ($enrollment) {
                DB::table('grade_enrollments')->insert([
                    'gradeID' => $grade->getKey(),
                    'enrollmentID' => $enrollment->getKey(),
                ]);
            }
        });

        return to_route('teacher');
    }

    private function authorizeClassSubject(User $teacher, Classe $classe, Subject $subject): void
    {
        $assigned = SubjectTeacherClasse::where([
            'userID' => $teacher->getKey(),
            'classeID' => $classe->getKey(),
            'subjectID' => $subject->getKey(),
        ])->exists();
        abort_unless($assigned, 403);

        $eligible = $subject->certificateDepartments()->whereKey($classe->certificateDepartmentID)->exists();
        abort_unless($eligible, 403);
    }
}
