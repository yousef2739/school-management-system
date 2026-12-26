<?php

namespace App\Http\Controllers;

use App\Models\CertificateDepartment;
use App\Models\GradeUserClasseSubjectTerm;
use App\Models\Subject;
use App\Models\Term;
use Illuminate\Http\Request;

class StudentPageController extends Controller
{
    public function index(Request $request)
    {
        $student = $request->user();
        $classe = $student->classe;
        $certificateDepartment = $classe ? CertificateDepartment::find($classe->certificateDepartmentID) : null;
        $gradeLinks = GradeUserClasseSubjectTerm::query()
            ->join('grades', 'grades.gradeID', '=', 'grade_user_classe_subject_terms.gradeID')
            ->where('userID', $student->getKey())
            ->where('role', 'student')
            ->orderBy('gradeUserClasseSubjectTermID')
            ->get(['subjectID', 'termID', 'grades.grade']);
        $historicalSubjects = Subject::whereKey($gradeLinks->pluck('subjectID')->unique()->values()->all())->get();
        $subjects = ($certificateDepartment?->subjects ?? collect())
            ->concat($historicalSubjects)->unique('subjectID');

        return view('student.index', [
            'student' => $student,
            'subjects' => $subjects,
            'terms' => Term::orderBy('termID')->get(),
            'grades' => $gradeLinks->groupBy(['subjectID', 'termID']),
        ]);
    }
}
