<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\GradeUserClasseSubjectTerm;
use App\Models\User;
use App\Support\AcademicCalendar;
use App\Support\AcademicWrite;
use App\Support\SchoolAccounts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GradeCorrectionController extends Controller
{
    public function index(User $student)
    {
        abort_unless(SchoolAccounts::records('student')->whereKey($student->getKey())->exists(), 404);
        $terms = AcademicCalendar::termsFor(AcademicCalendar::activeYearId())->where('active', 'yes')
            ->whereDoesntHave('closure')->pluck('termID')->all();
        $grades = DB::table('grade_user_classe_subject_terms as links')->where('links.userID', $student->getKey())
            ->where('links.role', 'student')->join('grades', 'grades.gradeID', '=', 'links.gradeID')
            ->join('terms', 'terms.termID', '=', 'links.termID')->join('classes', 'classes.classeID', '=', 'links.classeID')
            ->join('subjects', 'subjects.subjectID', '=', 'links.subjectID')->orderByDesc('links.gradeUserClasseSubjectTermID')
            ->paginate(20, ['links.gradeID', 'links.termID', 'grades.grade', 'terms.termName', 'classes.roomNbr', 'subjects.subjectName']);
        $corrections = DB::table('grade_corrections')->whereIn('gradeID', $grades->pluck('gradeID'))
            ->join('users', 'users.userID', '=', 'grade_corrections.actorID')->orderByDesc('correctionID')
            ->get(['grade_corrections.*', 'users.fName', 'users.lName'])->groupBy('gradeID');

        return view('admin.academic.grades', compact('student', 'terms', 'grades', 'corrections'));
    }

    public function update(Request $request, User $student, Grade $grade)
    {
        abort_unless(SchoolAccounts::records('student')->whereKey($student->getKey())->exists(), 404);
        $fields = $request->validate([
            'grade' => ['required', 'integer', 'between:0,100'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'revision' => ['required', 'integer', 'min:0'],
        ]);
        AcademicWrite::transaction(function () use ($request, $student, $grade, $fields) {
            $yearId = AcademicCalendar::lock();
            $locked = Grade::whereKey($grade->getKey())->lockForUpdate()->firstOrFail();
            $links = GradeUserClasseSubjectTerm::where('gradeID', $locked->getKey())->where('role', 'student')->get();
            $link = $links->firstWhere('userID', $student->getKey());
            abort_unless($link, 404);
            if ($links->count() !== 1) {
                throw ValidationException::withMessages(['grade' => 'This grade has ambiguous legacy ownership and requires manual review.']);
            }
            $term = AcademicCalendar::termsFor($yearId)->whereKey($link->termID)->where('active', 'yes')
                ->whereDoesntHave('closure')->sharedLock()->first();
            if (! $term) {
                throw ValidationException::withMessages(['grade' => 'Grades can only be corrected in the active academic term.']);
            }
            $revision = (int) DB::table('grade_corrections')->where('gradeID', $locked->getKey())->max('correctionID');
            if ($revision !== (int) $fields['revision'] || (int) $locked->grade === (int) $fields['grade']) {
                throw ValidationException::withMessages(['grade' => 'Reload the grade and enter a different value.']);
            }
            DB::table('grade_corrections')->insert([
                'gradeID' => $locked->getKey(), 'actorID' => $request->user()->getKey(),
                'previous_grade' => $locked->grade, 'new_grade' => $fields['grade'], 'reason' => $fields['reason'], 'corrected_at' => now(),
            ]);
            $locked->update(['grade' => $fields['grade']]);
        });

        return to_route('academic.grades.index', $student)->with('status', 'Grade corrected.');
    }
}
