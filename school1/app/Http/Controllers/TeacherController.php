<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Classe;
use App\Http\Requests\UpdateSchoolProfile;
use App\Models\Gender;
use App\Models\Nationalitie;
use App\Models\Subject;
use App\Support\AcademicCalendar;
use App\Support\AcademicWrite;
use App\Support\SchoolAccounts;
use App\Support\TeacherAssignments;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TeacherController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $status = $request->validate(['status' => ['nullable', 'in:active,archived,all']])['status'] ?? 'active';
        $teachers = SchoolAccounts::records('teacher');
        if ($status !== 'all') {
            $teachers->where('role', $status === 'active' ? 'teacher' : 'archived');
        }

        return view('admin.teacher.index', ['teachers' => $teachers->orderBy('lName')->orderBy('userID')->paginate(15)->withQueryString()]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $genders = Gender::all();
        $nationalities = Nationalitie::all();
        $classes = Classe::all();
        $subjects = Subject::all();
        $yearId = AcademicCalendar::activeYearId();

        return view('admin.teacher.create', compact('genders', 'nationalities', 'classes', 'subjects', 'yearId'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $fields = $request->validate([
            'fName' => ['required', 'string', 'max:10'],
            'lName' => ['required', 'string', 'max:10'],
            'father' => ['required', 'string', 'max:10'],
            'mother' => ['required', 'string', 'max:10'],
            'address' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'digits:8', 'unique:users,phone'],
            'birthdate' => ['required', 'date'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'genderID' => ['required', 'integer', 'exists:genders,genderID'],
            'nationalityID' => ['required', 'integer', 'exists:nationalities,nationalityID'],
            'classeID' => ['required', 'array', 'list'],
            'classeID.*' => ['required', 'integer', 'exists:classes,classeID'],
            'subjectID' => ['required', 'array', 'list'],
            'subjectID.*' => ['required', 'integer', 'exists:subjects,subjectID'],
            'academicYearID' => ['nullable', 'integer'],
        ]);

        if (count($fields['subjectID']) !== count($fields['classeID'])) {
            return to_route('teachers.create')->with('error1', 'Each class must have a subject.');
        }

        $assignments = [];
        foreach ($fields['classeID'] as $position => $classId) {
            $subjectId = (int) $fields['subjectID'][$position];
            $classId = (int) $classId;
            $pair = $classId.':'.$subjectId;

            if (isset($assignments[$pair])) {
                return to_route('teachers.create')->with('error1', 'You cannot assign the same subject and class twice.');
            }

            $classe = Classe::findOrFail($classId);
            $subject = Subject::findOrFail($subjectId);
            if (! TeacherAssignments::eligible($classe, $subject)) {
                return to_route('teachers.create')->with('error1', 'This subject is not in the class curriculum.');
            }

            $assignments[$pair] = ['classeID' => $classId, 'subjectID' => $subjectId];
        }

        AcademicWrite::transaction(function () use ($fields, $assignments) {
            $yearId = AcademicCalendar::lock();
            if ($yearId !== (isset($fields['academicYearID']) ? (int) $fields['academicYearID'] : null)) {
                throw ValidationException::withMessages(['classeID' => 'The active year changed. Reload before creating an assignment.']);
            }
            unset($fields['classeID'], $fields['subjectID'], $fields['academicYearID']);
            $teacher = User::create($fields + ['role' => 'teacher']);
            foreach ($assignments as $assignment) {
                TeacherAssignments::grant($teacher, Classe::findOrFail($assignment['classeID']), Subject::findOrFail($assignment['subjectID']), $yearId);
            }
        });

        return to_route('teachers.index')->with('success', 'Create Successfuly');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $teacher)
    {
        abort_unless(SchoolAccounts::records('teacher')->whereKey($teacher->getKey())->exists(), 404);
        $teacher->load(['gender', 'nationality']);

        return view('admin.teacher.show', ['teacher' => $teacher]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $teacher)
    {
        abort_unless($teacher->role === 'teacher', 404);

        return view('admin.accounts.edit', [
            'account' => $teacher, 'kind' => 'teachers', 'genders' => Gender::all(), 'nationalities' => Nationalitie::all(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateSchoolProfile $request, User $teacher)
    {
        SchoolAccounts::update($teacher, 'teacher', $request->validated());

        return to_route('teachers.show', $teacher)->with('status', 'Profile saved.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $teacher)
    {
        SchoolAccounts::remove($teacher, 'teacher', archiveOnly: false);
        return to_route('teachers.index')->with("delete" , "Delete Successfuly");

    }
}
