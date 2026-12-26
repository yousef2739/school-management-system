<?php

namespace App\Http\Controllers;

use App\Models\CertificateDepartment;
use App\Models\Grade;
use App\Models\GradeUserClasseSubjectTerm;
use Illuminate\Http\Request;

class StudentPageController extends Controller
{
    public function index(Request $request)
    {
        $student = $request->user();
        $classe = $student->classe;
        $certificateDepartment = $classe ? CertificateDepartment::find($classe->certificateDepartmentID) : null;
        $subjects = $certificateDepartment?->subjects ?? collect();
        $gradeRelations = GradeUserClasseSubjectTerm::where('userID', $student->getKey())
            ->where('role', 'student')->get();
        $gradeSubjectTerms = [];
        foreach($gradeRelations as $gradeRelation){
            $grade = Grade::where("gradeID" , $gradeRelation->gradeID)->get();
            $gradeSubjectTerms[] = [$grade[0]->grade , $gradeRelation->subjectID , $gradeRelation->termID];
        }
        return view("student.index" , ["subjects" => $subjects , "student" => $student , "gradeSubjectTerms" => $gradeSubjectTerms]);
    }
}
