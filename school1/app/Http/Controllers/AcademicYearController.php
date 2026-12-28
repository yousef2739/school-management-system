<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Term;
use App\Models\User;
use App\Support\AcademicCalendar;
use App\Support\AcademicWrite;
use App\Support\TeacherAssignments;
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
        $fields = $request->validate(['name' => ['required', 'string', 'max:80']] + $this->dates());

        $year = AcademicWrite::transaction(function () use ($fields) {
            AcademicCalendar::lock(exclusive: true);

            $this->validateYear($fields);

            return AcademicYear::create($fields);
        });

        return to_route('academic.years.show', $year)->with('status', 'Academic year created.');
    }

    public function show(AcademicYear $academicYear)
    {
        return view('admin.academic.year', [
            'year' => $academicYear,
            'activeYearId' => AcademicCalendar::activeYearId(),
            'terms' => $academicYear->terms()->with('closure')->orderByPivot('starts_on')->get(),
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
            TeacherAssignments::carryForward($currentId, $target->getKey());
            DB::table('academic_calendar')->where('slot', 'school')->update(['activeAcademicYearID' => $target->getKey()]);
        });

        return to_route('academic.years.show', $academicYear)->with('status', 'Academic year active. Assign students to their classes.');
    }

    public function storeTerm(Request $request, AcademicYear $academicYear)
    {
        $fields = $request->validate(['termName' => ['required', 'string', 'max:50']] + $this->dates());

        AcademicWrite::transaction(function () use ($academicYear, $fields) {
            AcademicCalendar::lock(exclusive: true);
            $year = AcademicYear::whereKey($academicYear->getKey())->firstOrFail();
            $this->validateTerm($year, $fields);

            $term = Term::create(['termName' => $fields['termName']]);
            $year->terms()->attach($term, ['starts_on' => $fields['starts_on'], 'ends_on' => $fields['ends_on']]);
        });

        return to_route('academic.years.show', $academicYear)->with('status', 'Academic term created.');
    }

    public function update(Request $request, AcademicYear $academicYear)
    {
        $fields = $request->validate(['name' => ['required', 'string', 'max:80']] + $this->dates());
        AcademicWrite::transaction(function () use ($academicYear, $fields) {
            $active = AcademicCalendar::lock(exclusive: true);
            $year = AcademicYear::findOrFail($academicYear->getKey());
            if ($year->closed_at) {
                throw ValidationException::withMessages(['name' => 'Closed academic years are read-only.']);
            }
            $datesChanged = $fields['starts_on'] !== $year->starts_on->toDateString() || $fields['ends_on'] !== $year->ends_on->toDateString();
            if (($datesChanged && $year->getKey() === $active) || $year->terms()->where(fn ($terms) => $terms
                ->where('academic_year_terms.starts_on', '<', $fields['starts_on'])
                ->orWhere('academic_year_terms.ends_on', '>', $fields['ends_on']))->exists()) {
                throw ValidationException::withMessages(['starts_on' => 'Keep the active year dates and contain all existing terms.']);
            }
            $this->validateYear($fields, $year);
            $year->update($fields);
        });

        return to_route('academic.years.show', $academicYear)->with('status', 'Academic year saved.');
    }

    public function destroy(AcademicYear $academicYear)
    {
        AcademicWrite::transaction(function () use ($academicYear) {
            $active = AcademicCalendar::lock(exclusive: true);
            $year = AcademicYear::findOrFail($academicYear->getKey());
            if ($year->closed_at || $year->getKey() === $active || $year->terms()->exists()
                || DB::table('student_enrollments')->where('academicYearID', $year->getKey())->exists()
                || DB::table('teacher_year_assignments')->where('academicYearID', $year->getKey())->exists()) {
                throw ValidationException::withMessages(['name' => 'This year is active, closed, or has academic records.']);
            }
            $year->delete();
        });

        return to_route('academic.years.index')->with('status', 'Unused academic year deleted.');
    }

    public function editTerm(AcademicYear $academicYear, Term $term)
    {
        $term = $academicYear->terms()->whereKey($term->getKey())->with('closure')->firstOrFail();

        return view('admin.academic.term-edit', ['year' => $academicYear, 'term' => $term]);
    }

    public function updateTerm(Request $request, AcademicYear $academicYear, Term $term)
    {
        $fields = $request->validate(['termName' => ['required', 'string', 'max:50']] + $this->dates());
        AcademicWrite::transaction(function () use ($academicYear, $term, $fields) {
            AcademicCalendar::lock(exclusive: true);
            $year = AcademicYear::findOrFail($academicYear->getKey());
            $current = $year->terms()->whereKey($term->getKey())->firstOrFail();
            $this->ensureUnusedTerm($year, $current);
            $this->validateTerm($year, $fields, $current);
            $current->update(['termName' => $fields['termName']]);
            $year->terms()->updateExistingPivot($current->getKey(), [
                'starts_on' => $fields['starts_on'], 'ends_on' => $fields['ends_on'],
            ]);
        });

        return to_route('academic.years.show', $academicYear)->with('status', 'Academic term saved.');
    }

    public function destroyTerm(AcademicYear $academicYear, Term $term)
    {
        AcademicWrite::transaction(function () use ($academicYear, $term) {
            AcademicCalendar::lock(exclusive: true);
            $year = AcademicYear::findOrFail($academicYear->getKey());
            $current = $year->terms()->whereKey($term->getKey())->firstOrFail();
            $this->ensureUnusedTerm($year, $current);
            $year->terms()->detach($current->getKey());
            $current->delete();
        });

        return to_route('academic.years.show', $academicYear)->with('status', 'Unused academic term deleted.');
    }

    public function closeTerm(Request $request, AcademicYear $academicYear, Term $term)
    {
        $request->validate(['confirm_close' => ['accepted']]);
        AcademicWrite::transaction(function () use ($academicYear, $term) {
            $active = AcademicCalendar::lock(exclusive: true);
            $current = $academicYear->terms()->whereKey($term->getKey())->firstOrFail();
            if ($academicYear->getKey() !== $active || $current->active !== 'yes') {
                throw ValidationException::withMessages(['termName' => 'Only the active term can be closed.']);
            }
            DB::table('academic_term_closures')->insert(['termID' => $current->getKey(), 'closed_at' => now()]);
            $current->update(['active' => 'no']);
        });

        return to_route('academic.years.show', $academicYear)->with('status', 'Academic term closed.');
    }

    private function dates(): array
    {
        return [
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ];
    }

    private function validateYear(array $fields, ?AcademicYear $year = null): void
    {
        $others = AcademicYear::query()->when($year, fn ($query) => $query->whereKeyNot($year->getKey()));
        if ((clone $others)->where('name', $fields['name'])->exists()) {
            throw ValidationException::withMessages(['name' => 'An academic year already uses this name.']);
        }
        if ($others->where('starts_on', '<=', $fields['ends_on'])->where('ends_on', '>=', $fields['starts_on'])->exists()) {
            throw ValidationException::withMessages(['starts_on' => 'Academic years cannot overlap.']);
        }
    }

    private function validateTerm(AcademicYear $year, array $fields, ?Term $term = null): void
    {
        if ($year->closed_at || $fields['starts_on'] < $year->starts_on->toDateString() || $fields['ends_on'] > $year->ends_on->toDateString()) {
            throw ValidationException::withMessages(['starts_on' => 'Term dates must fall within an open academic year.']);
        }
        $others = $year->terms()->when($term, fn ($query) => $query->whereKeyNot($term->getKey()));
        if ((clone $others)->where('termName', $fields['termName'])->exists()) {
            throw ValidationException::withMessages(['termName' => 'This year already has a term with that name.']);
        }
        if ($others->where('academic_year_terms.starts_on', '<=', $fields['ends_on'])
            ->where('academic_year_terms.ends_on', '>=', $fields['starts_on'])->exists()) {
            throw ValidationException::withMessages(['starts_on' => 'Terms cannot overlap within the same academic year.']);
        }
    }

    private function ensureUnusedTerm(AcademicYear $year, Term $term): void
    {
        if ($year->closed_at || $term->active === 'yes' || $term->closure()->exists()
            || DB::table('grade_user_classe_subject_terms')->where('termID', $term->getKey())->exists()) {
            throw ValidationException::withMessages(['termName' => 'This term is active, closed, or has grades.']);
        }
    }
}
