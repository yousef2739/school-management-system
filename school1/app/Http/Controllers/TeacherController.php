<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Classe;
use App\Models\ClasseTeacher;
use App\Models\Gender;
use App\Models\Nationalitie;
use App\Models\Subject;
use App\Models\SubjectTeacher;
use App\Models\SubjectTeacherClasse;
use App\Support\AcademicWrite;
use Illuminate\Http\Request;

class TeacherController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $teachers = User::where("role" , "teacher")->paginate(15);
        return view("admin.teacher.index" , ["teachers" => $teachers]); 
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
        return view("admin.teacher.create" , ["genders" => $genders , "nationalities" => $nationalities , "classes" => $classes , "subjects" => $subjects]);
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
            if (! $subject->certificateDepartments()->whereKey($classe->certificateDepartmentID)->exists()) {
                return to_route('teachers.create')->with('error1', 'This subject is not in the class curriculum.');
            }

            $assignments[$pair] = ['classeID' => $classId, 'subjectID' => $subjectId];
        }

        AcademicWrite::transaction(function () use ($fields, $assignments) {
            unset($fields['classeID'], $fields['subjectID']);
            $teacher = User::create($fields + ['role' => 'teacher']);
            $teacherId = $teacher->getKey();

            foreach ($assignments as $assignment) {
                SubjectTeacherClasse::create($assignment + ['userID' => $teacherId]);
            }
            foreach (array_unique(array_column($assignments, 'classeID')) as $classId) {
                ClasseTeacher::create(['classeID' => $classId, 'userID' => $teacherId]);
            }
            foreach (array_unique(array_column($assignments, 'subjectID')) as $subjectId) {
                SubjectTeacher::create(['subjectID' => $subjectId, 'userID' => $teacherId]);
            }
        });

        return to_route('teachers.index')->with('success', 'Create Successfuly');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $teacher)
    {
        if($teacher->role !== "teacher"){
            return to_route("teachers.index");
        }
        $classes =  $teacher->classes ;
        $subjects = $teacher->subjects ;
        return view("admin.teacher.show" , ["student" => $teacher , "classes" => $classes , "subjects" => $subjects]);
 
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
    public function destroy(User $teacher)
    {
        abort_unless($teacher->role === 'teacher', 404);

        AcademicWrite::transaction(function () use ($teacher) {
            $teacherToDelete = User::whereKey($teacher->getKey())->where('role', 'teacher')->lockForUpdate()->firstOrFail();
            $teacherToDelete->removePreservingAcademicHistory();
        });
        return to_route('teachers.index')->with("delete" , "Delete Successfuly");

    }
}
