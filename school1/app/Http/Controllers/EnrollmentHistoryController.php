<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Classe;
use App\Models\User;
use App\Support\AcademicCalendar;
use App\Support\SchoolAccounts;
use App\Support\StudentMembership;
use Illuminate\Http\Request;

class EnrollmentHistoryController extends Controller
{
    public function index()
    {
        $students = SchoolAccounts::records('student')
            ->orderBy('lName')->orderBy('fName')->paginate(20);

        return view('admin.academic.students', ['students' => $students]);
    }

    public function show(User $student)
    {
        abort_unless(SchoolAccounts::records('student')->whereKey($student->getKey())->exists(), 404);

        $activeYear = AcademicYear::find(AcademicCalendar::activeYearId());

        return view('admin.academic.enrollments', [
            'student' => $student,
            'activeYear' => $activeYear,
            'classes' => $activeYear && $student->role === 'student' ? Classe::orderBy('roomNbr')->get() : collect(),
            'current' => $activeYear ? $student->enrollments()->where('academicYearID', $activeYear->getKey())->where('is_current', true)->first() : null,
            'history' => $student->enrollments()->with(['classe', 'year'])->orderByDesc('enrollmentID')->paginate(20),
        ]);
    }

    public function store(Request $request, User $student)
    {
        abort_unless($student->role === 'student', 404);

        $fields = $request->validate([
            'classeID' => ['required', 'integer', 'exists:classes,classeID'],
            'academicYearID' => ['required', 'integer', 'exists:academic_years,academicYearID'],
            'expected_enrollment' => ['sometimes', 'integer', 'min:0'],
        ]);

        StudentMembership::transfer(
            $student, (int) $fields['classeID'], (int) $fields['academicYearID'],
            isset($fields['expected_enrollment']) ? (int) $fields['expected_enrollment'] : null,
        );

        return to_route('academic.enrollments.show', $student)->with('status', 'Enrollment saved.');
    }

    public function destroy(Request $request, User $student)
    {
        $fields = $request->validate([
            'academicYearID' => ['required', 'integer'], 'enrollmentID' => ['required', 'integer'],
            'confirm_withdrawal' => ['accepted'],
        ]);
        StudentMembership::withdraw($student, (int) $fields['academicYearID'], (int) $fields['enrollmentID']);

        return to_route('academic.enrollments.show', $student)->with('status', 'Enrollment closed.');
    }
}
