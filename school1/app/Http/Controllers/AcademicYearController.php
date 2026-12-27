<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Term;
use App\Models\User;
use App\Support\AcademicCalendar;
use App\Support\AcademicWrite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicYearController extends Controller
{
    public function index()
    {
        return view('admin.academic.years', [
            'years' => AcademicYear::orderByDesc('starts_on')->get(),
            'activeYearId' => AcademicCalendar::activeYearId(),
            'unassignedTerms' => AcademicCalendar::termsFor(null)->count(),
            'unlinkedGrades' => DB::table('grades')->whereNotExists(fn ($query) => $query
                ->selectRaw('1')->from('grade_enrollments')->whereColumn('grade_enrollments.gradeID', 'grades.gradeID'))->count(),
        ]);
    }

    public function store(Request $request)
    {
        $fields = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ]);

        $year = AcademicWrite::transaction(function () use ($fields) {
            AcademicCalendar::lock(exclusive: true);

            if (AcademicYear::where('name', $fields['name'])->exists()) {
                throw ValidationException::withMessages(['name' => 'An academic year already uses this name.']);
            }

            if (AcademicYear::where('starts_on', '<=', $fields['ends_on'])->where('ends_on', '>=', $fields['starts_on'])->exists()) {
                throw ValidationException::withMessages(['starts_on' => 'Academic years cannot overlap.']);
            }

            return AcademicYear::create($fields);
        });

        return to_route('academic.years.show', $year)->with('status', 'Academic year created.');
    }

    public function show(AcademicYear $academicYear)
    {
        return view('admin.academic.year', [
            'year' => $academicYear,
            'activeYearId' => AcademicCalendar::activeYearId(),
            'terms' => $academicYear->terms()->orderByPivot('starts_on')->get(),
        ]);
    }

    public function activate(Request $request, AcademicYear $academicYear)
    {
        $fields = $request->validate([
            'expected_year' => ['present', 'nullable', 'integer'],
            'confirm_rollover' => ['accepted'],
        ]);

        AcademicWrite::transaction(function () use ($academicYear, $fields) {
            $currentId = AcademicCalendar::lock(exclusive: true);
            $target = AcademicYear::whereKey($academicYear->getKey())->lockForUpdate()->firstOrFail();
            if ($currentId === $target->getKey()) {
                return;
            }

            $expectedId = isset($fields['expected_year']) ? (int) $fields['expected_year'] : null;
            if ($currentId !== $expectedId) {
                throw ValidationException::withMessages(['expected_year' => 'The active year changed. Reload before confirming rollover.']);
            }

            $current = $currentId === null ? null : AcademicYear::findOrFail($currentId);
            if ($target->closed_at || ($current && $target->starts_on <= $current->ends_on)) {
                throw ValidationException::withMessages(['expected_year' => 'Select a later academic year that has not been closed.']);
            }

            $projected = User::where('role', 'student')->whereNotNull('classeID');
            $untracked = (clone $projected)->whereDoesntHave('enrollments', fn ($query) => $query->where('is_current', true));
            $conflicts = (clone $projected)->whereDoesntHave('enrollments', fn ($query) => $query
                ->where('is_current', true)->where('academicYearID', $currentId)
                ->whereColumn('student_enrollments.classeID', 'users.classeID'));
            if ($currentId === null) {
                $conflicts->whereHas('enrollments', fn ($query) => $query->where('is_current', true));
            }
            if ($conflicts->exists()) {
                throw ValidationException::withMessages(['expected_year' => 'Current class assignments conflict with enrollment records. Review them before rollover.']);
            }
            if ($currentId === null) {
                $untracked->select('userID', 'classeID')->selectRaw("'legacy_snapshot'");
                DB::table('student_enrollments')->insertUsing(['userID', 'classeID', 'source'], $untracked);
            }

            $now = now();
            DB::table('student_enrollments')->where('is_current', true)->update(['is_current' => false, 'ended_at' => $now]);
            User::where('role', 'student')->whereNotNull('classeID')->update(['classeID' => null]);
            DB::table('classes')->where('nbrStud', '<>', 0)->update(['nbrStud' => 0]);
            Term::where('active', 'yes')->update(['active' => 'no']);
            if ($current) {
                $current->closed_at = $now;
                $current->save();
            }
            DB::table('academic_calendar')->where('slot', 'school')->update(['activeAcademicYearID' => $target->getKey()]);
        });

        return to_route('academic.years.show', $academicYear)->with('status', 'Academic year active. Assign students to their classes.');
    }

    public function storeTerm(Request $request, AcademicYear $academicYear)
    {
        $fields = $request->validate([
            'termName' => ['required', 'string', 'max:50'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ]);

        AcademicWrite::transaction(function () use ($academicYear, $fields) {
            AcademicCalendar::lock(exclusive: true);
            $year = AcademicYear::whereKey($academicYear->getKey())->firstOrFail();
            if ($year->closed_at || $fields['starts_on'] < $year->starts_on->toDateString() || $fields['ends_on'] > $year->ends_on->toDateString()) {
                throw ValidationException::withMessages(['starts_on' => 'Term dates must fall within an open academic year.']);
            }

            if ($year->terms()->where('termName', $fields['termName'])->exists()) {
                throw ValidationException::withMessages(['termName' => 'This year already has a term with that name.']);
            }

            if ($year->terms()->wherePivot('starts_on', '<=', $fields['ends_on'])->wherePivot('ends_on', '>=', $fields['starts_on'])->exists()) {
                throw ValidationException::withMessages(['starts_on' => 'Terms cannot overlap within the same academic year.']);
            }

            $term = Term::create(['termName' => $fields['termName']]);
            $year->terms()->attach($term, ['starts_on' => $fields['starts_on'], 'ends_on' => $fields['ends_on']]);
        });

        return to_route('academic.years.show', $academicYear)->with('status', 'Academic term created.');
    }
}
