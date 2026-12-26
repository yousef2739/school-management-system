<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Grade;
use App\Models\GradeUserClasseSubjectTerm;
use App\Models\Subject;
use App\Models\SubjectTeacherClasse;
use App\Models\Term;
use App\Models\User;
use App\Support\AcademicWrite;
use Illuminate\Http\Request;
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

        $term = Term::where('active', 'yes')->orderBy('termID')->first();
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
            'students' => $classe->students,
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
            abort_unless(
                User::whereKey($teacher->getKey())->where('role', 'teacher')->sharedLock()->first(),
                403,
            );

            // Lock the enrolled student so grade submissions for that student are serialized.
            $enrolledStudent = User::whereKey($student->getKey())
                ->where('role', 'student')
                ->where('classeID', $classe->getKey())
                ->lockForUpdate()
                ->first();
            abort_unless($enrolledStudent, 403);

            $term = Term::whereKey($fields['termID'])->where('active', 'yes')->sharedLock()->first();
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
