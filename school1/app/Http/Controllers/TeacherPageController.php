<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Grade;
use App\Models\GradeUserClasseSubjectTerm;
use App\Models\Subject;
use App\Models\User;
use App\Support\AcademicAnalytics;
use App\Support\AcademicCalendar;
use App\Support\AcademicWrite;
use App\Support\StudentMembership;
use App\Support\TeacherAssignments;
use App\Support\ReportOutput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeacherPageController extends Controller
{
    public function teacher(Request $request, AcademicAnalytics $analytics)
    {
        $context = $analytics->context();
        $assignments = $analytics->progress($context['yearId'], $context['term'], $request->user()->getKey())
            ->orderBy('class_name')->orderBy('class_id')->orderBy('subject_name')->orderBy('subject_id')->get();

        return response()->view('teacher.index', $context + ['assignments' => $assignments], 200, ReportOutput::HEADERS);
    }

    public function classe(Request $request, Classe $classe, Subject $subject)
    {
        $yearId = AcademicCalendar::activeYearId();
        $this->authorizeClassSubject($request->user(), $classe, $subject, $yearId);
        $term = AcademicCalendar::termsFor($yearId)->where('active', 'yes')->whereDoesntHave('closure')->first();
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

        return response()->view('teacher.classe', [
            'classe' => $classe,
            'subject' => $subject,
            'students' => StudentMembership::members($classe, $yearId)->get(),
            'term' => $term,
            'gradeStudents' => $gradeStudents,
        ], 200, ReportOutput::HEADERS);
    }

    public function addGrade(Request $request, User $student, Classe $classe, Subject $subject)
    {
        $teacher = $request->user();
        $this->authorizeClassSubject($teacher, $classe, $subject, AcademicCalendar::activeYearId());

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
            $this->authorizeClassSubject($teacher, $classe, $subject, $yearId);

            $enrolledStudent = User::whereKey($student->getKey())->where('role', 'student')->lockForUpdate()->first();
            abort_unless($enrolledStudent, 403);
            $enrollment = $enrolledStudent->enrollments()->where('is_current', true)
                ->where('academicYearID', $yearId)->where('classeID', $classe->getKey())->lockForUpdate()->first();
            abort_unless($yearId === null ? (int) $enrolledStudent->classeID === $classe->getKey() : $enrollment !== null, 403);

            $term = AcademicCalendar::termsFor($yearId)->whereKey($fields['termID'])->where('active', 'yes')
                ->whereDoesntHave('closure')->sharedLock()->first();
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

    private function authorizeClassSubject(User $teacher, Classe $classe, Subject $subject, ?int $yearId): void
    {
        $assigned = TeacherAssignments::forYear($yearId)->where([
            'userID' => $teacher->getKey(),
            'classeID' => $classe->getKey(),
            'subjectID' => $subject->getKey(),
        ])->exists();
        abort_unless($assigned, 403);

        abort_unless(TeacherAssignments::eligible($classe, $subject), 403);
    }
}
