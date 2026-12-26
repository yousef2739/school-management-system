<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Classe;
use App\Models\Gender;
use App\Models\Nationalitie;
use App\Models\Term;
use App\Support\AcademicWrite;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StudentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    { 
        $students = User::where("role" , "student")->paginate(15);
        return view("admin.student.index" , ["students" => $students]); 
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $genders = Gender::all();
        $nationalities = Nationalitie::all();
        $classes = Classe::withCount('students')->get()
            ->filter(fn (Classe $classe) => $classe->students_count < $classe->maxNbrStud);
        return view("admin.student.create" , ["genders" => $genders , "nationalities" => $nationalities , "classes" => $classes]);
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
        ]);

        $created = AcademicWrite::transaction(function () use ($fields) {
            // Every enrollment mutation locks the class before reading its membership.
            $classe = Classe::whereKey($fields['classeID'])->lockForUpdate()->firstOrFail();
            $enrolled = $classe->students()->count();

            if ($enrolled >= $classe->maxNbrStud) {
                $classe->update(['nbrStud' => $enrolled]);

                return false;
            }

            User::create($fields + ['role' => 'student']);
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
        // return $user ;
        if($student->role !== "student"){
            return to_route("students.index");
        }
        return view("admin.student.show" , ["student" => $student]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $student)
    {
        abort_unless($student->role === 'student', 404);

        AcademicWrite::transaction(function () use ($student) {
            $classe = $student->classeID
                ? Classe::whereKey($student->classeID)->lockForUpdate()->firstOrFail()
                : null;
            $studentToDelete = User::whereKey($student->getKey())->where('role', 'student')->lockForUpdate()->firstOrFail();
            abort_unless($studentToDelete->classeID === $student->classeID, 409);

            $studentToDelete->removePreservingGrades();
            $classe?->update(['nbrStud' => $classe->students()->count()]);
        });

        return response()->json(['delete']);
    }

    public function classe()
    {
        return view('admin.classe');
    }

    public function editClasse(Request $request)
    {
        $fields = $request->validate([
            'schoolarYear' => ['required', 'integer', 'between:1000,3000'],
        ]);

        AcademicWrite::transaction(function () use ($fields) {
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
        return view('admin.terms', ['terms' => Term::all()]);
    }

    public function editTerm(Request $request)
    {
        $fields = $request->validate([
            'termID' => ['required', 'integer', 'exists:terms,termID'],
        ]);

        AcademicWrite::transaction(function () use ($fields) {
            // Lock in a stable order so admins switching different terms serialize.
            $terms = Term::query()->orderBy('termID')->lockForUpdate()->get();
            $selected = $terms->find($fields['termID']);
            if (! $selected) {
                throw ValidationException::withMessages(['termID' => 'Select an existing academic term.']);
            }

            Term::where('active', 'yes')->whereKeyNot($selected->getKey())->update(['active' => 'no']);
            $selected->update(['active' => 'yes']);
        });

        return redirect('/terms');
    }
}
