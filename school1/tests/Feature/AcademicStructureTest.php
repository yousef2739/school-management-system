<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classe;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Support\CreatesSchoolUsers;
use Tests\TestCase;

class AcademicStructureTest extends TestCase
{
    use CreatesSchoolUsers, RefreshDatabase;

    private User $admin;
    private Classe $firstClass;
    private Classe $secondClass;
    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('languages')->insert(['languageID' => 1, 'languageName' => 'Fixture']);
        DB::table('sections')->insert(['sectionID' => 1, 'sectionName' => 'A']);
        DB::table('certificates')->insert(['certificateID' => 1, 'certificateName' => 'Fixture']);
        DB::table('departments')->insert(['departmentID' => 1, 'departmentName' => 'Fixture', 'code' => 'FA']);
        DB::table('certificate_departments')->insert(['certificateDepartmentID' => 1, 'certificateID' => 1, 'departmentID' => 1]);
        $base = ['languageID' => 1, 'sectionID' => 1, 'certificateDepartmentID' => 1, 'nbrStud' => 0, 'maxNbrStud' => 2, 'schoolarYear' => '2026'];
        $this->firstClass = Classe::create($base + ['roomNbr' => 'Room A']);
        $this->secondClass = Classe::create($base + ['roomNbr' => 'Room B']);
        $this->subject = Subject::create(['subjectName' => 'Fixture Subject']);
        $this->subject->certificateDepartments()->attach(1);
        $this->admin = $this->createSchoolUser('admin');
        $this->actingAs($this->admin);
    }

    public function test_only_administrators_can_manage_the_calendar_and_enrollments(): void
    {
        $student = $this->createSchoolUser('student');
        $year = $this->year(2026);

        foreach ([$student, $this->createSchoolUser('teacher')] as $user) {
            $this->actingAs($user)->get('/academic-years')->assertForbidden();
            $this->postJson(route('academic.years.store'), [])->assertForbidden();
            $this->postJson(route('academic.years.activate', $year), [])->assertForbidden();
            $this->postJson(route('academic.years.terms.store', $year), [])->assertForbidden();
            $this->get(route('academic.enrollments.index'))->assertForbidden();
            $this->get(route('academic.enrollments.show', $student))->assertForbidden();
            $this->postJson(route('academic.enrollments.store', $student), [])->assertForbidden();
        }
    }

    public function test_administrators_can_create_years_and_terms_with_valid_non_overlapping_dates(): void
    {
        $response = $this->post(route('academic.years.store'), [
            'name' => '2026–2027', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30',
        ]);
        $year = AcademicYear::where('name', '2026–2027')->firstOrFail();
        $response->assertRedirect(route('academic.years.show', $year));
        $this->get(route('academic.years.show', $year))->assertOk()->assertSeeText($year->name);

        $this->postJson(route('academic.years.store'), [
            'name' => 'Overlap', 'starts_on' => '2027-06-01', 'ends_on' => '2028-06-30',
        ])->assertUnprocessable()->assertJsonValidationErrors('starts_on');

        $term = $this->term($year, '2026-09-01', '2026-12-31');
        $this->assertDatabaseHas('academic_year_terms', ['termID' => $term->getKey(), 'academicYearID' => $year->getKey()]);
        $this->postJson('/terms', ['termID' => $term->getKey()])->assertUnprocessable()->assertJsonValidationErrors('termID');

        foreach ([['2026-08-01', '2026-08-31'], ['2026-12-01', '2027-02-28']] as [$start, $end]) {
            $this->postJson(route('academic.years.terms.store', $year), [
                'termName' => 'Invalid', 'starts_on' => $start, 'ends_on' => $end,
            ])->assertUnprocessable()->assertJsonValidationErrors('starts_on');
        }
        $this->assertDatabaseCount('terms', 1);
    }

    public function test_activation_requires_confirmation_and_rejects_stale_rollovers_and_closed_years(): void
    {
        $first = $this->year(2026);
        $next = $this->year(2027);
        $later = $this->year(2028);

        $this->postJson(route('academic.years.activate', $first), ['expected_year' => null])
            ->assertUnprocessable()->assertJsonValidationErrors('confirm_rollover');
        $this->activate($first);
        $this->activate($next, $first);
        $this->postJson(route('academic.years.activate', $later), ['expected_year' => $first->getKey(), 'confirm_rollover' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('expected_year');
        $this->postJson(route('academic.years.activate', $first), ['expected_year' => $next->getKey(), 'confirm_rollover' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('expected_year');
        $this->postJson('/classes', ['schoolarYear' => 2028])->assertUnprocessable()->assertJsonValidationErrors('schoolarYear');

        $this->assertNotNull($first->refresh()->closed_at);
        $this->assertDatabaseHas('academic_calendar', ['slot' => 'school', 'activeAcademicYearID' => $next->getKey()]);
    }

    public function test_transfer_and_year_progression_preserve_grade_membership_and_teacher_attribution(): void
    {
        $first = $this->year(2026);
        $next = $this->year(2027);
        $oldTerm = $this->term($first, '2026-09-01', '2026-12-31');
        $newTerm = $this->term($next, '2027-09-01', '2027-12-31');
        $student = $this->createSchoolUser('student');
        $teacher = $this->createSchoolUser('teacher');
        foreach ([$this->firstClass, $this->secondClass] as $classe) {
            $teacher->classes()->attach($classe->getKey(), ['subjectID' => $this->subject->getKey()]);
        }

        $this->activate($first);
        $this->postJson('/terms', ['termID' => $newTerm->getKey()])->assertUnprocessable()->assertJsonValidationErrors('termID');
        $this->post('/terms', ['termID' => $oldTerm->getKey()])->assertRedirect('/terms');
        $this->assign($student, $this->firstClass, $first);
        $initial = $student->enrollments()->firstOrFail();
        $oldUrl = route('grades.store', [$student, $this->firstClass, $this->subject]);
        $this->actingAs($teacher)->post($oldUrl, ['grade' => 84, 'termID' => $oldTerm->getKey()])->assertRedirect('/teacher');
        $gradeId = DB::table('grades')->where('grade', 84)->value('gradeID');

        $this->actingAs($this->admin);
        $this->assign($student, $this->secondClass, $first);
        $this->assertFalse($initial->refresh()->is_current);
        $this->assertNotNull($initial->ended_at);
        $this->assertEquals(0, $this->firstClass->refresh()->nbrStud);
        $this->assertEquals(1, $this->secondClass->refresh()->nbrStud);
        $this->actingAs($teacher)->postJson($oldUrl, ['grade' => 85, 'termID' => $oldTerm->getKey()])->assertForbidden();

        $this->actingAs($this->admin);
        $this->activate($next, $first);
        $this->assertNull($student->refresh()->classeID);
        $this->assertDatabaseMissing('terms', ['active' => 'yes']);
        $this->assertDatabaseMissing('student_enrollments', ['userID' => $student->getKey(), 'is_current' => true]);
        $this->assertDatabaseHas('grade_enrollments', ['gradeID' => $gradeId, 'enrollmentID' => $initial->getKey()]);
        $this->assertDatabaseHas('grade_user_classe_subject_terms', ['gradeID' => $gradeId, 'role' => 'teacher', 'userID' => $teacher->getKey()]);

        $this->assign($student, $this->firstClass, $next);
        $this->post('/terms', ['termID' => $newTerm->getKey()])->assertRedirect('/terms');
        $this->actingAs($teacher)->postJson($oldUrl, ['grade' => 85, 'termID' => $oldTerm->getKey()])
            ->assertUnprocessable()->assertJsonValidationErrors('termID');
        $this->post($oldUrl, ['grade' => 91, 'termID' => $newTerm->getKey()])->assertRedirect('/teacher');

        $report = $this->actingAs($student)->get('/studentPage')->assertOk()
            ->assertSeeText($first->name)->assertSeeText($next->name);
        $this->assertMatchesRegularExpression('/>\s*84\s*</', $report->getContent());
        $this->assertMatchesRegularExpression('/>\s*91\s*</', $report->getContent());
        $this->assertDatabaseCount('grade_enrollments', 2);
        $this->assertEquals(3, $student->enrollments()->count());
    }

    public function test_failed_transfer_and_full_classes_preserve_the_original_enrollment(): void
    {
        $year = $this->year(2026);
        $this->activate($year);
        $student = $this->createSchoolUser('student');
        $other = $this->createSchoolUser('student');
        $this->secondClass->update(['maxNbrStud' => 1]);
        $this->assign($student, $this->firstClass, $year);
        $this->assign($other, $this->secondClass, $year);

        $fields = ['classeID' => $this->secondClass->getKey(), 'academicYearID' => $year->getKey()];
        $this->postJson(route('academic.enrollments.store', $student), $fields)
            ->assertUnprocessable()->assertJsonValidationErrors('classeID');

        $this->secondClass->update(['maxNbrStud' => 2]);
        StudentEnrollment::creating(fn () => throw new RuntimeException('Synthetic transfer failure.'));
        $this->postJson(route('academic.enrollments.store', $student), $fields)->assertServerError();
        $this->assertEquals(1, $student->enrollments()->count());
        $this->assertDatabaseHas('student_enrollments', ['userID' => $student->getKey(), 'classeID' => $this->firstClass->getKey(), 'is_current' => true]);
        $this->assertEquals($this->firstClass->getKey(), $student->refresh()->classeID);
        $this->assertEquals(1, $this->firstClass->refresh()->nbrStud);
        $this->assertEquals(1, $this->secondClass->refresh()->nbrStud);
    }

    public function test_first_activation_preserves_a_known_legacy_class_without_guessing_its_start(): void
    {
        $student = $this->createSchoolUser('student', $this->firstClass);
        $year = $this->year(2026);
        $this->activate($year);

        $legacy = $student->enrollments()->firstOrFail();
        $this->assertSame('legacy_snapshot', $legacy->source);
        $this->assertNull($legacy->academicYearID);
        $this->assertNull($legacy->started_at);
        $this->assertNotNull($legacy->ended_at);
        $this->assertFalse($legacy->is_current);
        $this->assertNull($student->refresh()->classeID);
    }

    public function test_failed_rollover_keeps_the_previous_year_term_and_enrollments_active(): void
    {
        $first = $this->year(2026);
        $next = $this->year(2027);
        $term = $this->term($first, '2026-09-01', '2026-12-31');
        $student = $this->createSchoolUser('student');
        $this->activate($first);
        $this->assign($student, $this->firstClass, $first);
        $this->post('/terms', ['termID' => $term->getKey()])->assertRedirect('/terms');
        AcademicYear::updating(fn () => throw new RuntimeException('Synthetic rollover failure.'));

        $this->postJson(route('academic.years.activate', $next), ['expected_year' => $first->getKey(), 'confirm_rollover' => 1])
            ->assertServerError();
        $this->assertDatabaseHas('academic_calendar', ['slot' => 'school', 'activeAcademicYearID' => $first->getKey()]);
        $this->assertDatabaseHas('terms', ['termID' => $term->getKey(), 'active' => 'yes']);
        $this->assertDatabaseHas('student_enrollments', ['userID' => $student->getKey(), 'academicYearID' => $first->getKey(), 'is_current' => true]);
        $this->assertEquals($this->firstClass->getKey(), $student->refresh()->classeID);
        $this->assertEquals(1, $this->firstClass->refresh()->nbrStud);
    }

    public function test_student_creation_uses_the_displayed_year_and_rejects_a_stale_form(): void
    {
        $first = $this->year(2026);
        $next = $this->year(2027);
        $this->activate($first);
        $this->activate($next, $first);
        $fields = [
            'fName' => 'Fixture', 'lName' => 'Student', 'father' => 'Fixture', 'mother' => 'Fixture',
            'address' => 'Fixture Address', 'phone' => fake()->unique()->numerify('########'),
            'email' => 'new-year-student@example.invalid', 'password' => 'fixture-only-password',
            'birthdate' => '2000-01-01', 'genderID' => 1, 'nationalityID' => 1, 'classeID' => $this->firstClass->getKey(),
        ];
        $this->postJson('/students', $fields + ['academicYearID' => $first->getKey()])
            ->assertUnprocessable()->assertJsonValidationErrors('classeID');
        $this->assertDatabaseMissing('users', ['email' => $fields['email']]);

        $this->post('/students', $fields + ['academicYearID' => $next->getKey()])->assertRedirect('/students');
        $student = User::where('email', $fields['email'])->firstOrFail();
        $this->assertDatabaseHas('student_enrollments', [
            'userID' => $student->getKey(), 'classeID' => $this->firstClass->getKey(), 'academicYearID' => $next->getKey(),
        ]);
    }

    public function test_accounts_with_enrollment_history_are_archived_without_erasing_membership(): void
    {
        $year = $this->year(2026);
        $student = $this->createSchoolUser('student');
        $this->activate($year);
        $this->assign($student, $this->firstClass, $year);

        $this->delete(route('students.destroy', $student))->assertOk()->assertExactJson(['delete']);

        $this->assertDatabaseHas('users', ['userID' => $student->getKey(), 'role' => 'archived']);
        $closed = $student->enrollments()->firstOrFail();
        $this->assertFalse($closed->is_current);
        $this->assertNotNull($closed->ended_at);
        $this->assertEquals(0, $this->firstClass->refresh()->nbrStud);
        $this->get(route('academic.enrollments.show', $student))->assertOk()->assertSeeText('Room A');
    }

    public function test_database_prevents_two_current_memberships_for_one_student(): void
    {
        $year = $this->year(2026);
        $student = $this->createSchoolUser('student');
        $this->activate($year);
        $this->assign($student, $this->firstClass, $year);

        $this->expectException(UniqueConstraintViolationException::class);
        $student->enrollments()->create(['classeID' => $this->secondClass->getKey(), 'academicYearID' => $year->getKey()]);
    }

    private function year(int $firstYear): AcademicYear
    {
        return AcademicYear::create([
            'name' => $firstYear.'–'.($firstYear + 1), 'starts_on' => $firstYear.'-09-01', 'ends_on' => ($firstYear + 1).'-06-30',
        ]);
    }

    private function term(AcademicYear $year, string $start, string $end): Term
    {
        $this->post(route('academic.years.terms.store', $year), [
            'termName' => 'Semester One', 'starts_on' => $start, 'ends_on' => $end,
        ])->assertRedirect(route('academic.years.show', $year));

        return $year->terms()->firstOrFail();
    }

    private function activate(AcademicYear $target, ?AcademicYear $from = null): void
    {
        $this->post(route('academic.years.activate', $target), ['expected_year' => $from?->getKey(), 'confirm_rollover' => 1])
            ->assertRedirect(route('academic.years.show', $target))->assertSessionHasNoErrors();
    }

    private function assign(User $student, Classe $class, AcademicYear $year): void
    {
        $this->post(route('academic.enrollments.store', $student), ['classeID' => $class->getKey(), 'academicYearID' => $year->getKey()])
            ->assertRedirect(route('academic.enrollments.show', $student))->assertSessionHasNoErrors();
    }
}
