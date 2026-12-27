<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Classe;
use App\Models\Language;
use App\Models\Section;
use App\Support\AcademicCalendar;
use App\Support\AcademicWrite;
use App\Support\StudentMembership;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClassCatalogController extends Controller
{
    public function index()
    {
        return view('admin.academic.classes', [
            'classes' => Classe::orderBy('roomNbr')->orderBy('classeID')->paginate(20),
            'legacy' => AcademicCalendar::activeYearId() === null,
        ] + $this->lookups());
    }

    public function edit(Classe $classe)
    {
        return view('admin.academic.class-edit', ['classe' => $classe] + $this->lookups());
    }

    public function store(Request $request)
    {
        $this->save($request);

        return to_route('classes.index')->with('status', 'Class created.');
    }

    public function update(Request $request, Classe $classe)
    {
        $this->save($request, $classe);

        return to_route('classes.index')->with('status', 'Class saved.');
    }

    public function destroy(Classe $classe)
    {
        AcademicWrite::transaction(function () use ($classe) {
            AcademicCalendar::lock(exclusive: true);
            $current = Classe::whereKey($classe->getKey())->lockForUpdate()->firstOrFail();
            if ($this->hasRecords($current)) {
                throw ValidationException::withMessages(['roomNbr' => 'This class has students, assignments, or academic history.']);
            }
            $current->delete();
        });

        return to_route('classes.index')->with('status', 'Unused class deleted.');
    }

    private function save(Request $request, ?Classe $classe = null): void
    {
        $fields = $request->validate([
            'roomNbr' => ['required', 'string', 'max:15'],
            'languageID' => ['required', 'integer', 'exists:languages,languageID'],
            'sectionID' => ['required', 'integer', 'exists:sections,sectionID'],
            'certificateDepartmentID' => ['required', 'integer', 'exists:certificate_departments,certificateDepartmentID'],
            'maxNbrStud' => ['required', 'integer', 'between:1,32767'],
        ]);
        AcademicWrite::transaction(function () use ($classe, $fields) {
            $yearId = AcademicCalendar::lock(exclusive: true);
            $current = $classe ? Classe::whereKey($classe->getKey())->lockForUpdate()->firstOrFail() : new Classe;
            $current->fill($fields);
            $context = $current->only(['roomNbr', 'languageID', 'sectionID', 'certificateDepartmentID']);
            if ((! $current->exists || $current->isDirty(array_keys($context)))
                && Classe::where($context)->when($classe, fn ($query) => $query->whereKeyNot($classe->getKey()))->exists()) {
                throw ValidationException::withMessages(['roomNbr' => 'This class already exists.']);
            }
            if ($current->exists) {
                if ($current->isDirty(['languageID', 'sectionID', 'certificateDepartmentID']) && $this->hasRecords($current)) {
                    throw ValidationException::withMessages(['certificateDepartmentID' => 'Create a new class to change the academic context of a class with records.']);
                }
                $count = StudentMembership::members($current, $yearId)->count();
                if ($count > (int) $fields['maxNbrStud']) {
                    throw ValidationException::withMessages(['maxNbrStud' => 'Capacity cannot be smaller than current enrollment.']);
                }
                $current->nbrStud = $count;
            } else {
                $current->nbrStud = 0;
                $current->schoolarYear = $yearId === null ? now()->format('Y') : AcademicYear::findOrFail($yearId)->starts_on->format('Y');
            }
            $current->save();
        });
    }

    private function hasRecords(Classe $classe): bool
    {
        foreach (['users', 'student_enrollments', 'classe_teachers', 'subject_teacher_classes',
            'teacher_year_assignments', 'grade_user_classe_subject_terms'] as $table) {
            if (DB::table($table)->where('classeID', $classe->getKey())->exists()) {
                return true;
            }
        }

        return false;
    }

    private function lookups(): array
    {
        return [
            'languages' => Language::orderBy('languageName')->pluck('languageName', 'languageID'),
            'sections' => Section::orderBy('sectionName')->pluck('sectionName', 'sectionID'),
            'programs' => DB::table('certificate_departments as program')->join('certificates as c', 'c.certificateID', '=', 'program.certificateID')
                ->join('departments as d', 'd.departmentID', '=', 'program.departmentID')->orderBy('certificateName')->orderBy('departmentName')
                ->get(['program.certificateDepartmentID', 'c.certificateName', 'd.departmentName'])
                ->mapWithKeys(fn ($program) => [$program->certificateDepartmentID => $program->certificateName.' · '.$program->departmentName]),
        ];
    }
}
