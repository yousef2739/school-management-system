<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use App\Support\AcademicCalendar;
use App\Support\AcademicWrite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubjectCatalogController extends Controller
{
    public function index()
    {
        return view('admin.academic.subjects', [
            'subjects' => Subject::withCount('certificateDepartments')->orderBy('subjectName')->paginate(20),
            'programs' => $this->programs(),
        ]);
    }

    public function edit(Subject $subject)
    {
        return view('admin.academic.subject-edit', ['subject' => $subject->load('certificateDepartments'), 'programs' => $this->programs()]);
    }

    public function store(Request $request)
    {
        $this->save($request);

        return to_route('subjects.index')->with('status', 'Subject created.');
    }

    public function update(Request $request, Subject $subject)
    {
        $this->save($request, $subject);

        return to_route('subjects.index')->with('status', 'Subject saved.');
    }

    public function destroy(Subject $subject)
    {
        AcademicWrite::transaction(function () use ($subject) {
            AcademicCalendar::lock(exclusive: true);
            $current = Subject::whereKey($subject->getKey())->lockForUpdate()->firstOrFail();
            if ($this->hasRecords($current) || $current->certificateDepartments()->exists()) {
                throw ValidationException::withMessages(['subjectName' => 'Remove unused curriculum links before deleting a subject. Assignments and grades must be retained.']);
            }
            $current->delete();
        });

        return to_route('subjects.index')->with('status', 'Unused subject deleted.');
    }

    private function save(Request $request, ?Subject $subject = null): void
    {
        $fields = $request->validate([
            'subjectName' => ['required', 'string', 'max:30'],
            'programs' => ['sometimes', 'array', 'list'],
            'programs.*' => ['required', 'integer', 'distinct', 'exists:certificate_departments,certificateDepartmentID'],
        ]);
        AcademicWrite::transaction(function () use ($subject, $fields) {
            AcademicCalendar::lock(exclusive: true);
            $current = $subject ? Subject::whereKey($subject->getKey())->lockForUpdate()->firstOrFail() : new Subject;
            $programs = $fields['programs'] ?? [];
            $removed = $current->exists ? $current->certificateDepartments()->pluck('certificate_departments.certificateDepartmentID')->diff($programs)->all() : [];
            if ($removed && $this->hasRecords($current, $removed)) {
                throw ValidationException::withMessages(['programs' => 'A removed curriculum still has assignments or historical grades for this subject.']);
            }
            $current->subjectName = $fields['subjectName'];
            if ($current->isDirty('subjectName') && Subject::where('subjectName', $current->subjectName)
                ->when($subject, fn ($query) => $query->whereKeyNot($subject->getKey()))->exists()) {
                throw ValidationException::withMessages(['subjectName' => 'This subject name is already in use.']);
            }
            $current->save();
            $current->certificateDepartments()->sync($programs);
        });
    }

    private function hasRecords(Subject $subject, array $programs = []): bool
    {
        foreach (['subject_teacher_classes', 'teacher_year_assignments', 'grade_user_classe_subject_terms'] as $table) {
            $records = DB::table($table)->where($table.'.subjectID', $subject->getKey());
            if ($programs) {
                $records->join('classes', 'classes.classeID', '=', $table.'.classeID')->whereIn('classes.certificateDepartmentID', $programs);
            }
            if ($records->exists()) {
                return true;
            }
        }

        return ! $programs && DB::table('subject_teachers')->where('subjectID', $subject->getKey())->exists();
    }

    private function programs()
    {
        return DB::table('certificate_departments as program')->join('certificates as c', 'c.certificateID', '=', 'program.certificateID')
            ->join('departments as d', 'd.departmentID', '=', 'program.departmentID')->orderBy('certificateName')->orderBy('departmentName')
            ->get(['program.certificateDepartmentID', 'c.certificateName', 'd.departmentName']);
    }
}
