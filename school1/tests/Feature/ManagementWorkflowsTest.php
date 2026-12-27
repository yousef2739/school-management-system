<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classe;
use App\Models\Grade;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Support\CreatesSchoolUsers;
use Tests\TestCase;

class ManagementWorkflowsTest extends TestCase
{
    use CreatesSchoolUsers, RefreshDatabase;

    private User $admin;
    private Classe $classroom;
    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('languages')->insert(['languageID' => 1, 'languageName' => 'Fixture']);
        DB::table('sections')->insert([['sectionID' => 1, 'sectionName' => 'A'], ['sectionID' => 2, 'sectionName' => 'B']]);
        DB::table('certificates')->insert(['certificateID' => 1, 'certificateName' => 'Fixture']);
        DB::table('departments')->insert(['departmentID' => 1, 'departmentName' => 'Fixture', 'code' => 'FA']);
        DB::table('certificate_departments')->insert(['certificateDepartmentID' => 1, 'certificateID' => 1, 'departmentID' => 1]);
        $this->classroom = Classe::create([
            'roomNbr' => 'Fixture Room', 'languageID' => 1, 'sectionID' => 1, 'certificateDepartmentID' => 1,
            'schoolarYear' => '2026', 'nbrStud' => 0, 'maxNbrStud' => 3,
        ]);
        $this->subject = Subject::create(['subjectName' => 'Fixture Subject']);
        $this->subject->certificateDepartments()->attach(1);
        $this->admin = $this->createSchoolUser('admin');
        $this->actingAs($this->admin);
    }

    public function test_profile_updates_validate_unique_fields_and_keep_role_and_enrollment_separate(): void
    {
        $student = $this->createSchoolUser('student', $this->classroom);
        $teacher = $this->createSchoolUser('teacher');
        $this->get(route('students.edit', $student))->assertOk()->assertSeeText('Edit profile');
        $profile = $this->profile($student);
        $this->putJson(route('students.update', $student), ['email' => $teacher->email, 'birthdate' => '2999-01-01'] + $profile)
            ->assertUnprocessable()->assertJsonValidationErrors(['email', 'birthdate']);
        $this->put(route('students.update', $student), [
            'fName' => 'Updated', 'role' => 'admin', 'classeID' => null, 'password' => 'untrusted-change',
        ] + $profile)->assertRedirect(route('students.show', $student));
        $this->assertDatabaseHas('users', [
            'userID' => $student->getKey(), 'fName' => 'Updated', 'role' => 'student', 'classeID' => $this->classroom->getKey(),
            'password' => $student->password,
        ]);
        $this->get(route('teachers.edit', $teacher))->assertOk();
        $this->put(route('teachers.update', $teacher), ['address' => 'New Fixture Address'] + $this->profile($teacher))
            ->assertRedirect(route('teachers.show', $teacher));
        $this->assertSame('New Fixture Address', $teacher->refresh()->address);
        $this->putJson(route('teachers.update', $student), $profile)->assertForbidden();
    }

    public function test_student_search_status_class_filter_details_and_pagination(): void
    {
        $archived = $this->createSchoolUser('student', $this->classroom, ['fName' => 'Findable']);
        $this->post(route('students.archive', $archived))->assertRedirect(route('students.show', $archived));
        $active = $this->createSchoolUser('student', $this->classroom, ['fName' => 'Visible']);
        for ($index = 1; $index <= 15; $index++) {
            $this->createSchoolUser('student', $this->classroom, ['fName' => 'Visible', 'lName' => 'Fixture'.str_pad((string) $index, 2, '0', STR_PAD_LEFT)]);
        }
        $this->get(route('students.index', ['q' => 'Visible', 'classeID' => $this->classroom->getKey()]))
            ->assertOk()->assertSeeText('Visible')->assertSee('page=2')->assertDontSeeText('Findable');
        $this->get(route('students.index', ['status' => 'archived', 'q' => 'Findable']))->assertOk()
            ->assertSeeText('Findable')->assertDontSeeText($active->email);
        $this->get(route('students.show', $archived))->assertOk()->assertSeeText('Grades and corrections')->assertSeeText('Reactivate account');
        $this->get(route('students.index', ['q' => '%']))->assertSeeText('No matching students.');
    }

    public function test_student_reactivation_preserves_enrollment_history_and_rejects_pre_archive_sessions(): void
    {
        $year = $this->activateYear(2026);
        $student = $this->createSchoolUser('student', null, ['password' => 'original-fixture-password']);
        $this->post(route('academic.enrollments.store', $student), $this->enrollmentFields($year))
            ->assertRedirect(route('academic.enrollments.show', $student));
        $this->post(route('students.archive', $student))->assertRedirect(route('students.show', $student));
        $this->assertEquals(0, $this->classroom->refresh()->nbrStud);
        $this->assertFalse($student->enrollments()->sole()->is_current);

        $this->postJson(route('students.reactivate', $student), $this->reactivation('original-fixture-password'))
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson(route('students.reactivate', $student), $this->reactivation(str_repeat('é', 38)))
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->post(route('students.reactivate', $student), $this->reactivation('new-fixture-password'))
            ->assertRedirect(route('students.show', $student));
        $this->assertNull($student->refresh()->classeID);
        $this->assertSame('student', $student->role);
        $this->assertEquals(1, $student->enrollments()->count());
        $this->actingAs($student)->withSession(['school_account_version' => 'obsolete'])->get(route('student.portal'))
            ->assertRedirect(route('login'));
        $this->post('/login', ['email' => $student->email, 'password' => 'original-fixture-password'])->assertSessionHasErrorsIn('login', 'email');
        $this->post('/login', ['email' => $student->email, 'password' => 'new-fixture-password'])->assertRedirect(route('student.portal'));
        $this->get(route('student.portal'))->assertOk();
    }

    public function test_withdrawal_is_confirmed_and_cannot_end_a_replacement_enrollment(): void
    {
        $year = $this->activateYear(2026);
        $student = $this->createSchoolUser('student');
        $url = route('academic.enrollments.store', $student);
        $this->post($url, $this->enrollmentFields($year))->assertSessionHasNoErrors();
        $before = $student->enrollments()->sole()->getKey();
        $fields = ['academicYearID' => $year->getKey(), 'enrollmentID' => $before];
        $this->deleteJson($url, $fields)->assertUnprocessable()->assertJsonValidationErrors('confirm_withdrawal');
        $fields['confirm_withdrawal'] = true;
        $this->delete($url, $fields)->assertSessionHasNoErrors();
        $this->post($url, $this->enrollmentFields($year))->assertSessionHasNoErrors();
        $this->deleteJson($url, $fields)->assertUnprocessable()->assertJsonValidationErrors('classeID');
        $this->postJson($url, $this->enrollmentFields($year) + ['expected_enrollment' => $before])
            ->assertUnprocessable()->assertJsonValidationErrors('classeID');
        $this->assertDatabaseHas('student_enrollments', ['enrollmentID' => $before, 'is_current' => false]);
        $this->assertEquals(1, $this->classroom->refresh()->nbrStud);
    }

    public function test_year_assignments_validate_curriculum_duplicates_and_preserve_prior_year_authorization(): void
    {
        $year = $this->activateYear(2026);
        $teacher = $this->createSchoolUser('teacher');
        $ineligible = Subject::create(['subjectName' => 'Unlinked']);
        $url = route('academic.assignments.store', $teacher);
        $fields = $this->enrollmentFields($year) + ['subjectID' => $this->subject->getKey()];
        $this->get(route('academic.assignments.index', $teacher))->assertOk();
        $this->postJson($url, ['subjectID' => $ineligible->getKey()] + $fields)->assertUnprocessable()->assertJsonValidationErrors('subjectID');
        $this->post($url, $fields)->assertSessionHasNoErrors();
        $this->postJson($url, $fields)->assertUnprocessable()->assertJsonValidationErrors('subjectID');
        $next = $this->activateYear(2027, $year);
        $this->deleteJson($url, $fields)->assertUnprocessable()->assertJsonValidationErrors('classeID');
        $this->delete($url, ['academicYearID' => $next->getKey()] + $fields)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('teacher_year_assignments', ['academicYearID' => $year->getKey(), 'userID' => $teacher->getKey(), 'removed_at' => null]);
        $this->assertNotNull(DB::table('teacher_year_assignments')->where('academicYearID', $next->getKey())->value('removed_at'));
        $this->actingAs($teacher)->get(route('teacher.classe', [$this->classroom, $this->subject]))->assertForbidden();
        $this->actingAs($this->admin)->post($url, ['academicYearID' => $next->getKey()] + $fields)->assertSessionHasNoErrors();
        $this->actingAs($teacher)->get(route('teacher.classe', [$this->classroom, $this->subject]))->assertOk();
    }

    public function test_active_teacher_assignment_has_database_level_uniqueness(): void
    {
        $year = $this->activateYear(2026);
        $teacher = $this->createSchoolUser('teacher');
        $pair = $this->enrollmentFields($year) + ['userID' => $teacher->getKey(), 'subjectID' => $this->subject->getKey()];
        DB::table('teacher_year_assignments')->insert($pair);
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('teacher_year_assignments')->insert($pair);
    }

    public function test_teacher_reactivation_does_not_regrant_assignments_or_change_attribution(): void
    {
        [$year, $term, $grade, $student, $teacher] = $this->gradedStudent();
        $this->post(route('teachers.archive', $teacher))->assertRedirect(route('teachers.show', $teacher));
        $this->get(route('teachers.index', ['status' => 'archived']))->assertSeeText($teacher->email);
        $this->post(route('teachers.reactivate', $teacher), $this->reactivation('teacher-new-password'))
            ->assertRedirect(route('teachers.show', $teacher));
        $this->assertDatabaseHas('grade_user_classe_subject_terms', ['gradeID' => $grade->getKey(), 'role' => 'teacher', 'userID' => $teacher->getKey()]);
        $this->assertDatabaseMissing('teacher_year_assignments', ['academicYearID' => $year->getKey(), 'userID' => $teacher->getKey(), 'removed_at' => null]);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->post('/login', ['email' => $teacher->email, 'password' => 'teacher-new-password'])->assertRedirect(route('teacher'));
        $this->get(route('teacher'))->assertSeeText('No teaching assignments.');
    }

    public function test_grade_correction_requires_admin_reason_and_current_revision_and_preserves_attribution(): void
    {
        [$year, $term, $grade, $student, $teacher] = $this->gradedStudent();
        $url = route('academic.grades.update', [$student, $grade]);
        $fields = ['grade' => 92, 'reason' => 'Verified transcription error', 'revision' => 0];
        $this->actingAs($teacher)->patchJson($url, $fields)->assertForbidden();
        $this->actingAs($student)->patchJson($url, $fields)->assertForbidden();
        $this->actingAs($this->admin)->get(route('academic.grades.index', $student))->assertOk()->assertSeeText('Correct grade');
        $other = $this->createSchoolUser('student');
        $this->patchJson(route('academic.grades.update', [$other, $grade]), $fields)->assertNotFound();
        $this->patchJson($url, ['reason' => ' '] + $fields)->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->patch($url, $fields)->assertRedirect(route('academic.grades.index', $student));
        $this->patchJson($url, ['grade' => 97] + $fields)->assertUnprocessable()->assertJsonValidationErrors('grade');
        $this->assertDatabaseHas('grade_corrections', [
            'gradeID' => $grade->getKey(), 'actorID' => $this->admin->getKey(), 'previous_grade' => 84, 'new_grade' => 92, 'reason' => $fields['reason'],
        ]);
        $this->assertDatabaseHas('grade_user_classe_subject_terms', ['gradeID' => $grade->getKey(), 'role' => 'teacher', 'userID' => $teacher->getKey()]);
        $this->assertDatabaseCount('grade_enrollments', 1);
        $this->actingAs($student)->get(route('student.portal'))->assertSeeText('92');
    }

    public function test_grade_correction_rolls_back_the_audit_on_failure_and_closed_terms_stay_locked(): void
    {
        [$year, $term, $grade, $student, $teacher] = $this->gradedStudent();
        $url = route('academic.grades.update', [$student, $grade]);
        $fields = ['grade' => 93, 'reason' => 'Verified transcription error', 'revision' => 0];
        Grade::updating(fn () => throw new RuntimeException('Synthetic failure'));
        $this->patchJson($url, $fields)->assertServerError();
        $this->assertDatabaseCount('grade_corrections', 0);
        $this->assertEquals(84, $grade->refresh()->grade);
        $this->post(route('academic.years.terms.close', [$year, $term]), ['confirm_close' => true])->assertSessionHasNoErrors();
        $this->postJson('/terms', ['termID' => $term->getKey()])->assertUnprocessable()->assertJsonValidationErrors('termID');
        $this->patchJson($url, $fields)->assertUnprocessable()->assertJsonValidationErrors('grade');
        $this->get(route('academic.grades.index', $student))->assertDontSeeText('Correct grade');
        $this->actingAs($teacher)->postJson(route('grades.store', [$student, $this->classroom, $this->subject]), [
            'termID' => $term->getKey(), 'grade' => 93,
        ])->assertUnprocessable()->assertJsonValidationErrors('termID');
    }

    public function test_class_and_subject_catalogs_protect_dependencies_and_allow_unused_deletion(): void
    {
        [$year, $term, $grade, $student, $teacher] = $this->gradedStudent();
        $fields = ['roomNbr' => 'Unused', 'languageID' => 1, 'sectionID' => 1, 'certificateDepartmentID' => 1, 'maxNbrStud' => 2];
        $this->get(route('classes.index'))->assertOk();
        $this->post(route('classes.store'), $fields)->assertRedirect(route('classes.index'));
        $unused = Classe::where('roomNbr', 'Unused')->sole();
        $this->put(route('classes.update', $unused), ['roomNbr' => 'Renamed'] + $fields)->assertRedirect(route('classes.index'));
        $this->delete(route('classes.destroy', $unused))->assertRedirect(route('classes.index'));
        $this->deleteJson(route('classes.destroy', $this->classroom))->assertUnprocessable()->assertJsonValidationErrors('roomNbr');
        $this->putJson(route('classes.update', $this->classroom), ['sectionID' => 2] + $fields)->assertUnprocessable()->assertJsonValidationErrors('certificateDepartmentID');
        $this->get(route('subjects.index'))->assertOk();
        $this->post(route('subjects.store'), ['subjectName' => 'Unused Subject'])->assertRedirect(route('subjects.index'));
        $unusedSubject = Subject::where('subjectName', 'Unused Subject')->sole();
        $this->delete(route('subjects.destroy', $unusedSubject))->assertRedirect(route('subjects.index'));
        $this->deleteJson(route('subjects.destroy', $this->subject))->assertUnprocessable()->assertJsonValidationErrors('subjectName');
        $this->putJson(route('subjects.update', $this->subject), ['subjectName' => 'Fixture Subject', 'programs' => []])
            ->assertUnprocessable()->assertJsonValidationErrors('programs');
        $this->assertDatabaseHas('grades', ['gradeID' => $grade->getKey(), 'grade' => 84]);
    }

    public function test_year_and_term_edits_check_dates_and_delete_only_unused_records(): void
    {
        $year = AcademicYear::create($this->yearFields(2026));
        $this->put(route('academic.years.update', $year), ['name' => 'Updated Year'] + $this->yearFields(2026))->assertSessionHasNoErrors();
        $termUrl = route('academic.years.terms.store', $year);
        $fields = ['termName' => 'First', 'starts_on' => '2026-09-01', 'ends_on' => '2026-12-31'];
        $this->post($termUrl, $fields)->assertSessionHasNoErrors();
        $term = $year->terms()->sole();
        $this->get(route('academic.years.terms.edit', [$year, $term]))->assertOk()->assertSeeText('Save term');
        $this->put(route('academic.years.terms.update', [$year, $term]), ['termName' => 'Renamed'] + $fields)->assertSessionHasNoErrors();
        $this->putJson(route('academic.years.update', $year), ['starts_on' => '2026-10-01'] + $this->yearFields(2026))
            ->assertUnprocessable()->assertJsonValidationErrors('starts_on');
        $this->deleteJson(route('academic.years.destroy', $year))->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->delete(route('academic.years.terms.destroy', [$year, $term]))->assertSessionHasNoErrors();
        $this->delete(route('academic.years.destroy', $year))->assertRedirect(route('academic.years.index'));
        $this->assertModelMissing($term);
        $this->assertModelMissing($year);
    }

    public function test_teacher_and_student_cannot_manage_accounts_or_catalogs(): void
    {
        $teacher = $this->createSchoolUser('teacher');
        $student = $this->createSchoolUser('student');
        foreach ([$teacher, $student] as $actor) {
            $this->actingAs($actor)->putJson(route('students.update', $student), [])->assertForbidden();
            $this->postJson(route('teachers.archive', $teacher))->assertForbidden();
            $this->postJson(route('students.reactivate', $student))->assertForbidden();
            $this->postJson(route('academic.assignments.store', $teacher))->assertForbidden();
            $this->deleteJson(route('academic.enrollments.destroy', $student))->assertForbidden();
            $this->get(route('classes.index'))->assertForbidden();
            $this->postJson(route('subjects.store'))->assertForbidden();
        }
    }

    private function gradedStudent(): array
    {
        $year = $this->activateYear(2026);
        $this->post(route('academic.years.terms.store', $year), [
            'termName' => 'Fixture Term', 'starts_on' => '2026-09-01', 'ends_on' => '2026-12-31',
        ])->assertSessionHasNoErrors();
        $term = $year->terms()->sole();
        $this->post('/terms', ['termID' => $term->getKey()])->assertSessionHasNoErrors();
        $student = $this->createSchoolUser('student');
        $teacher = $this->createSchoolUser('teacher');
        $this->post(route('academic.enrollments.store', $student), $this->enrollmentFields($year))->assertSessionHasNoErrors();
        $this->post(route('academic.assignments.store', $teacher), $this->enrollmentFields($year) + ['subjectID' => $this->subject->getKey()])->assertSessionHasNoErrors();
        $this->actingAs($teacher)->post(route('grades.store', [$student, $this->classroom, $this->subject]), ['termID' => $term->getKey(), 'grade' => 84])
            ->assertRedirect(route('teacher'));
        $this->actingAs($this->admin);

        return [$year, $term, Grade::sole(), $student, $teacher];
    }

    private function activateYear(int $start, ?AcademicYear $previous = null): AcademicYear
    {
        $year = AcademicYear::create($this->yearFields($start));
        $this->post(route('academic.years.activate', $year), ['expected_year' => $previous?->getKey(), 'confirm_rollover' => true])
            ->assertSessionHasNoErrors();

        return $year;
    }

    private function yearFields(int $start): array
    {
        return ['name' => 'Year '.$start, 'starts_on' => $start.'-09-01', 'ends_on' => ($start + 1).'-06-30'];
    }

    private function enrollmentFields(AcademicYear $year): array
    {
        return ['academicYearID' => $year->getKey(), 'classeID' => $this->classroom->getKey()];
    }

    private function reactivation(string $password): array
    {
        return ['confirm_reactivation' => '1', 'password' => $password, 'password_confirmation' => $password];
    }

    private function profile(User $account): array
    {
        return $account->only(['fName', 'lName', 'father', 'mother', 'address', 'phone', 'email', 'birthdate', 'genderID', 'nationalityID']);
    }
}
