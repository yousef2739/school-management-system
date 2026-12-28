<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Classe;
use App\Models\Gender;
use App\Models\Nationalitie;
use App\Models\Term;
use App\Http\Requests\UpdateSchoolProfile;
use App\Support\AcademicCalendar;
use App\Support\AcademicWrite;
use App\Support\SchoolAccounts;
use App\Support\StudentMembership;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StudentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    { 
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,archived,all'],
            'classeID' => ['nullable', 'integer', 'exists:classes,classeID'],
        ]);
        $students = SchoolAccounts::records('student')->with('classe');
        $status = $filters['status'] ?? 'active';
        if ($status !== 'all') {
            $students->where('role', $status === 'active' ? 'student' : 'archived');
        }
        if (isset($filters['classeID'])) {
            $students->where('classeID', $filters['classeID']);
        }
        if (isset($filters['q'])) {
            $pattern = '%'.strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $students->where(fn ($query) => $query->whereRaw("fName LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("lName LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("email LIKE ? ESCAPE '!'", [$pattern]));
        }

        return view('admin.student.index', [
            'students' => $students->orderBy('lName')->orderBy('fName')->orderBy('userID')->paginate(15)->withQueryString(),
            'classes' => Classe::orderBy('roomNbr')->get(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $genders = Gender::all();
        $nationalities = Nationalitie::all();
        $yearId = AcademicCalendar::activeYearId();
        $count = $yearId === null ? 'students' : [
            'enrollments as students_count' => fn ($query) => $query->where('academicYearID', $yearId)->where('is_current', true),
        ];
        $classes = Classe::withCount($count)->get()
            ->filter(fn (Classe $classe) => $classe->students_count < $classe->maxNbrStud);
        return view('admin.student.create', compact('genders', 'nationalities', 'classes', 'yearId'));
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
            'classeID' => ['required', 'integer', 'exists:classes,classeID'],
            'academicYearID' => ['nullable', 'integer'],
        ]);

        $created = AcademicWrite::transaction(function () use ($fields) {
            $yearId = AcademicCalendar::lock();
            $expectedYearId = isset($fields['academicYearID']) ? (int) $fields['academicYearID'] : null;
            if ($yearId !== $expectedYearId) {
                throw ValidationException::withMessages(['classeID' => 'The active year changed. Reload before enrolling the student.']);
            }
            unset($fields['academicYearID']);

            // Every enrollment mutation locks the class before reading its membership.
            $classe = Classe::whereKey($fields['classeID'])->lockForUpdate()->firstOrFail();
            $enrolled = StudentMembership::members($classe, $yearId)->count();

            if ($enrolled >= $classe->maxNbrStud) {
                $classe->update(['nbrStud' => $enrolled]);

                return false;
            }

            $student = User::create($fields + ['role' => 'student']);
            StudentMembership::start($student, $classe, $yearId);
            $classe->update(['nbrStud' => $enrolled + 1]);

            return true;
        });

        if (! $created) {
            throw ValidationException::withMessages(['classeID' => 'This class is full.']);
        }

        return to_route('students.index')->with('success', 'Create Successfuly');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $student)
    {
        abort_unless(SchoolAccounts::records('student')->whereKey($student->getKey())->exists(), 404);
        $student->load(['gender', 'nationality', 'classe']);

        return view('admin.student.show', ['student' => $student]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $student)
    {
        abort_unless($student->role === 'student', 404);

        return view('admin.accounts.edit', [
            'account' => $student, 'kind' => 'students', 'genders' => Gender::all(), 'nationalities' => Nationalitie::all(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateSchoolProfile $request, User $student)
    {
        SchoolAccounts::update($student, 'student', $request->validated());

        return to_route('students.show', $student)->with('status', 'Profile saved.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $student)
    {
        SchoolAccounts::remove($student, 'student', archiveOnly: false);

        return response()->json(['delete']);
    }

    public function editClasse(Request $request)
    {
        $fields = $request->validate([
            'schoolarYear' => ['required', 'integer', 'between:1000,3000'],
        ]);

        AcademicWrite::transaction(function () use ($fields) {
            if (AcademicCalendar::lock(exclusive: true) !== null) {
                throw ValidationException::withMessages(['schoolarYear' => 'Use Academic Years to activate the next year.']);
            }

            $classes = Classe::query()->orderBy('classeID')->lockForUpdate()->get();
            $counts = User::where('role', 'student')->whereNotNull('classeID')
                ->selectRaw('classeID, COUNT(*) AS enrollment')->groupBy('classeID')->pluck('enrollment', 'classeID');

            foreach ($classes as $classe) {
                $classe->update([
                    'schoolarYear' => $fields['schoolarYear'],
                    'nbrStud' => $counts->get($classe->getKey(), 0),
                ]);
            }
        });

        return to_route('admin.dashboard');
    }

    public function terms()
    {
        $yearId = AcademicCalendar::activeYearId();

        return view('admin.terms', [
            'terms' => AcademicCalendar::termsFor($yearId)->whereDoesntHave('closure')->orderBy('termID')->get(),
            'yearId' => $yearId,
        ]);
    }

    public function editTerm(Request $request)
    {
        $fields = $request->validate([
            'termID' => ['required', 'integer', 'exists:terms,termID'],
        ]);

        AcademicWrite::transaction(function () use ($fields) {
            $yearId = AcademicCalendar::lock(exclusive: true);
            $selected = AcademicCalendar::termsFor($yearId)->whereKey($fields['termID'])
                ->whereDoesntHave('closure')->lockForUpdate()->first();
            if (! $selected) {
                throw ValidationException::withMessages(['termID' => 'Select a term from the current academic calendar.']);
            }

            Term::where('active', 'yes')->whereKeyNot($selected->getKey())->update(['active' => 'no']);
            $selected->update(['active' => 'yes']);
        });

        return redirect('/terms');
    }
}
