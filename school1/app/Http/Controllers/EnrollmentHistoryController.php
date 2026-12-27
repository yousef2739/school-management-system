<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Classe;
use App\Models\User;
use App\Support\AcademicCalendar;
use App\Support\StudentMembership;
use Illuminate\Http\Request;

class EnrollmentHistoryController extends Controller
{
    public function index()
    {
        $students = User::where(fn ($query) => $query->where('role', 'student')
            ->orWhere(fn ($archive) => $archive->where('role', 'archived')->whereHas('enrollments')))
            ->orderBy('lName')->orderBy('fName')->paginate(20);

        return view('admin.academic.students', ['students' => $students]);
    }

    public function show(User $student)
    {
        abort_unless($student->role === 'student' || ($student->role === 'archived' && $student->enrollments()->exists()), 404);

        $activeYear = AcademicYear::find(AcademicCalendar::activeYearId());

        return view('admin.academic.enrollments', [
            'student' => $student,
            'activeYear' => $activeYear,
            'classes' => $activeYear && $student->role === 'student' ? Classe::orderBy('roomNbr')->get() : collect(),
            'history' => $student->enrollments()->with(['classe', 'year'])->orderByDesc('enrollmentID')->paginate(20),
        ]);
    }

    public function store(Request $request, User $student)
    {
        abort_unless($student->role === 'student', 404);

        $fields = $request->validate([
            'classeID' => ['required', 'integer', 'exists:classes,classeID'],
            'academicYearID' => ['required', 'integer', 'exists:academic_years,academicYearID'],
        ]);

        StudentMembership::transfer($student, (int) $fields['classeID'], (int) $fields['academicYearID']);

        return to_route('academic.enrollments.show', $student)->with('status', 'Enrollment saved.');
    }
}
