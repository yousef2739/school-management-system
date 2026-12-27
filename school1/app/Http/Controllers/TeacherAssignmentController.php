<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Subject;
use App\Models\User;
use App\Support\AcademicCalendar;
use App\Support\AcademicWrite;
use App\Support\SchoolAccounts;
use App\Support\TeacherAssignments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeacherAssignmentController extends Controller
{
    public function index(User $teacher)
    {
        abort_unless(SchoolAccounts::records('teacher')->whereKey($teacher->getKey())->exists(), 404);
        $yearId = AcademicCalendar::activeYearId();
        $history = DB::table('teacher_year_assignments')->where('userID', $teacher->getKey())
            ->join('academic_years', 'academic_years.academicYearID', '=', 'teacher_year_assignments.academicYearID')
            ->join('classes', 'classes.classeID', '=', 'teacher_year_assignments.classeID')
            ->join('subjects', 'subjects.subjectID', '=', 'teacher_year_assignments.subjectID')
            ->orderByDesc('assignmentID')->paginate(20, [
                'teacher_year_assignments.*', 'academic_years.name', 'classes.roomNbr', 'subjects.subjectName',
            ]);
        $current = TeacherAssignments::forYear($yearId)->where('userID', $teacher->getKey())
            ->join('classes', 'classes.classeID', '=', $yearId === null ? 'subject_teacher_classes.classeID' : 'teacher_year_assignments.classeID')
            ->join('subjects', 'subjects.subjectID', '=', $yearId === null ? 'subject_teacher_classes.subjectID' : 'teacher_year_assignments.subjectID')
            ->orderBy('roomNbr')->get(['classes.classeID', 'classes.roomNbr', 'subjects.subjectID', 'subjects.subjectName']);

        return view('admin.academic.assignments', [
            'teacher' => $teacher, 'yearId' => $yearId, 'history' => $history, 'current' => $current,
            'classes' => Classe::orderBy('roomNbr')->get(), 'subjects' => Subject::orderBy('subjectName')->get(),
        ]);
    }

    public function store(Request $request, User $teacher)
    {
        return $this->change($request, $teacher, remove: false);
    }

    public function destroy(Request $request, User $teacher)
    {
        return $this->change($request, $teacher, remove: true);
    }

    private function change(Request $request, User $teacher, bool $remove)
    {
        $fields = $request->validate([
            'academicYearID' => ['present', 'nullable', 'integer'],
            'classeID' => ['required', 'integer', 'exists:classes,classeID'],
            'subjectID' => ['required', 'integer', 'exists:subjects,subjectID'],
        ]);
        AcademicWrite::transaction(function () use ($teacher, $fields, $remove) {
            $yearId = AcademicCalendar::lock();
            if ($yearId !== (isset($fields['academicYearID']) ? (int) $fields['academicYearID'] : null)) {
                throw ValidationException::withMessages(['classeID' => 'The active year changed. Reload the assignments page.']);
            }
            $locked = User::whereKey($teacher->getKey())->where('role', 'teacher')->lockForUpdate()->firstOrFail();
            if ($remove) {
                TeacherAssignments::revoke($locked, $yearId, ['classeID' => $fields['classeID'], 'subjectID' => $fields['subjectID']]);
            } else {
                TeacherAssignments::grant($locked, Classe::findOrFail($fields['classeID']), Subject::findOrFail($fields['subjectID']), $yearId);
            }
        });

        return to_route('academic.assignments.index', $teacher)->with('status', $remove ? 'Assignment removed.' : 'Assignment saved.');
    }
}
