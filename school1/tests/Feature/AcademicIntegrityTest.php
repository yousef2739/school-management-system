<?php

namespace Tests\Feature;

use App\Models\Classe;
use App\Models\Grade;
use App\Models\Subject;
use App\Models\SubjectTeacher;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\Support\CreatesSchoolUsers;
use Tests\TestCase;

class AcademicIntegrityTest extends TestCase
{
    use CreatesSchoolUsers, RefreshDatabase;

    private Classe $classe;
    private Subject $subject;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('languages')->insert(['languageID' => 1, 'languageName' => 'Fixture']);
        DB::table('sections')->insert(['sectionID' => 1, 'sectionName' => 'A']);
        DB::table('certificates')->insert(['certificateID' => 1, 'certificateName' => 'Fixture']);
        DB::table('departments')->insert(['departmentID' => 1, 'departmentName' => 'Fixture', 'code' => 'FA']);
        DB::table('certificate_departments')->insert(['certificateDepartmentID' => 1, 'certificateID' => 1, 'departmentID' => 1]);
        $this->classe = $this->createClasse('Room A', 2, 0);
        $this->subject = Subject::create(['subjectName' => 'Fixture Subject']);
        $this->subject->certificateDepartments()->attach(1);
        $this->admin = $this->createSchoolUser('admin');
        $this->actingAs($this->admin);
    }

    public function test_student_creation_uses_live_capacity_and_does_not_require_an_image(): void
    {
        $this->createSchoolUser('student', $this->classe);
        $this->classe->update(['nbrStud' => 80]);
        $this->get('/students/create')->assertOk()->assertSeeText('Room A');

        $fields = $this->accountFields('new-student');
        $this->post('/students', $fields + ['classeID' => $this->classe->getKey(), 'role' => 'admin'])
            ->assertRedirect(route('students.index'));

        $student = User::where('email', $fields['email'])->firstOrFail();
        $this->assertSame('student', $student->role);
        $this->assertNull($student->image);
        $this->assertTrue(Hash::check($fields['password'], $student->password));
        $this->assertEquals(2, $this->classe->refresh()->nbrStud);
        $this->get('/students/create')->assertOk()->assertDontSeeText('Room A');
    }

    public function test_full_class_rejects_enrollment_even_when_the_stored_count_is_low(): void
    {
        $this->classe->update(['maxNbrStud' => 1]);
        $this->createSchoolUser('student', $this->classe);
        $fields = $this->accountFields('overflow');

        $this->postJson('/students', $fields + ['classeID' => $this->classe->getKey()])
            ->assertUnprocessable()->assertJsonValidationErrors('classeID');

        $this->assertDatabaseMissing('users', ['email' => $fields['email']]);
        $this->assertEquals(1, $this->classe->refresh()->nbrStud);
    }

    public function test_a_failed_student_save_does_not_change_enrollment(): void
    {
        User::created(function (User $user): void {
            if ($user->role === 'student') {
                throw new RuntimeException('Synthetic enrollment failure.');
            }
        });
        $fields = $this->accountFields('failed-student');

        $this->postJson('/students', $fields + ['classeID' => $this->classe->getKey()])->assertServerError();
        $this->assertDatabaseMissing('users', ['email' => $fields['email']]);
        $this->assertEquals(0, $this->classe->refresh()->nbrStud);
    }

    public function test_teacher_creation_allows_multiple_distinct_assignments_and_optional_images(): void
    {
        $secondClass = $this->createClasse('Room B', 3, 0);
        $secondSubject = Subject::create(['subjectName' => 'Fixture Two']);
        $secondSubject->certificateDepartments()->attach(1);
        $fields = $this->accountFields('new-teacher');

        $this->post('/teachers', $fields + [
            'classeID' => [$this->classe->getKey(), $this->classe->getKey(), $secondClass->getKey()],
            'subjectID' => [$this->subject->getKey(), $secondSubject->getKey(), $this->subject->getKey()],
        ])->assertRedirect(route('teachers.index'));

        $teacher = User::where('email', $fields['email'])->firstOrFail();
        $this->assertSame('teacher', $teacher->role);
        $this->assertNull($teacher->image);
        $this->assertTrue(Hash::check($fields['password'], $teacher->password));
        $this->assertDatabaseCount('classe_teachers', 2);
        $this->assertDatabaseCount('subject_teachers', 2);
        $this->assertDatabaseCount('subject_teacher_classes', 3);
        $this->assertDatabaseHas('subject_teacher_classes', [
            'userID' => $teacher->getKey(), 'classeID' => $secondClass->getKey(), 'subjectID' => $this->subject->getKey(),
        ]);
    }

    public function test_exact_duplicate_teacher_assignments_are_rejected_before_provisioning(): void
    {
        $fields = $this->accountFields('duplicate-teacher');

        $this->post('/teachers', $fields + [
            'classeID' => [$this->classe->getKey(), (string) $this->classe->getKey()],
            'subjectID' => [$this->subject->getKey(), (string) $this->subject->getKey()],
        ])->assertRedirect(route('teachers.create'))->assertSessionHas('error1');

        $this->assertDatabaseMissing('users', ['email' => $fields['email']]);
        $this->assertDatabaseCount('subject_teacher_classes', 0);
    }

    public function test_teacher_assignment_failure_rolls_back_account_and_all_links(): void
    {
        SubjectTeacher::creating(fn () => throw new RuntimeException('Synthetic assignment failure.'));
        $fields = $this->accountFields('failed-teacher');

        $this->postJson('/teachers', $fields + [
            'classeID' => [$this->classe->getKey()], 'subjectID' => [$this->subject->getKey()],
        ])->assertServerError();

        $this->assertDatabaseMissing('users', ['email' => $fields['email']]);
        foreach (['classe_teachers', 'subject_teachers', 'subject_teacher_classes'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_student_deletion_reconciles_counts_and_retains_grade_history(): void
    {
        $student = $this->createSchoolUser('student', $this->classe, ['remember_token' => 'fixture']);
        $other = $this->createSchoolUser('student', $this->classe);
        $teacher = $this->createSchoolUser('teacher');
        $term = Term::create(['termName' => 'Fixture Term']);
        $grade = $this->createGrade($student, $teacher, $term);
        $this->classe->update(['nbrStud' => 99]);

        $this->delete('/students/'.$student->getKey())->assertOk()->assertExactJson(['delete']);

        $this->assertDatabaseHas('users', ['userID' => $student->getKey(), 'role' => 'archived', 'remember_token' => null]);
        $this->assertDatabaseHas('grades', ['gradeID' => $grade->getKey(), 'grade' => 88]);
        $this->assertDatabaseHas('grade_user_classe_subject_terms', ['gradeID' => $grade->getKey(), 'userID' => $student->getKey(), 'role' => 'student']);
        $this->assertEquals(1, $this->classe->refresh()->nbrStud);

        $this->delete('/students/'.$other->getKey())->assertOk();
        $this->assertDatabaseMissing('users', ['userID' => $other->getKey()]);
        $this->assertEquals(0, $this->classe->refresh()->nbrStud);
    }

    public function test_teacher_deletion_retains_existing_grade_attribution(): void
    {
        $student = $this->createSchoolUser('student', $this->classe);
        $teacher = $this->createSchoolUser('teacher');
        $term = Term::create(['termName' => 'Fixture Term']);
        $grade = $this->createGrade($student, $teacher, $term);

        $this->delete('/teachers/'.$teacher->getKey())->assertRedirect(route('teachers.index'));

        $this->assertDatabaseHas('users', ['userID' => $teacher->getKey(), 'role' => 'archived']);
        $this->assertDatabaseHas('grade_user_classe_subject_terms', ['gradeID' => $grade->getKey(), 'userID' => $teacher->getKey(), 'role' => 'teacher']);
        $this->assertDatabaseCount('grade_user_classe_subject_terms', 2);
    }

    public function test_archived_accounts_cannot_sign_in_or_resume_an_existing_session(): void
    {
        $student = $this->createSchoolUser('student', $this->classe);
        $guard = Auth::guard();
        $sessionKey = $guard->getName();
        $rememberCookie = $guard->getRecallerName();
        $guard->login($student, true);
        $rememberToken = $student->getRememberToken();
        $student->update(['role' => 'archived']);

        $this->withSession([$sessionKey => $student->getKey()]);
        $this->withCookie($rememberCookie, $student->getKey().'|'.$rememberToken.'|'.$student->getAuthPassword());
        Auth::forgetGuards();

        $this->get('/studentPage')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->from('/')->post('/login', ['email' => $student->email, 'password' => 'fixture-only-password'])
            ->assertRedirect(route('login'))->assertSessionHasErrorsIn('login', 'email');
        $this->assertGuest();
    }

    public function test_rollover_preserves_enrollment_and_grades_and_recalculates_every_count(): void
    {
        $this->classe->update(['nbrStud' => 9]);
        $empty = $this->createClasse('Room B', 2, 5);
        $student = $this->createSchoolUser('student', $this->classe);
        $teacher = $this->createSchoolUser('teacher');
        $term = Term::create(['termName' => 'Fixture Term', 'active' => 'yes']);
        $grade = $this->createGrade($student, $teacher, $term);

        $this->post('/classes', ['schoolarYear' => 2027])->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('classes', ['classeID' => $this->classe->getKey(), 'schoolarYear' => '2027', 'nbrStud' => 1]);
        $this->assertDatabaseHas('classes', ['classeID' => $empty->getKey(), 'schoolarYear' => '2027', 'nbrStud' => 0]);
        $this->assertDatabaseHas('users', ['userID' => $student->getKey(), 'classeID' => $this->classe->getKey()]);
        $this->assertDatabaseHas('grades', ['gradeID' => $grade->getKey()]);
        $this->assertDatabaseCount('grade_user_classe_subject_terms', 2);
    }

    public function test_student_report_shows_historical_grades_after_curriculum_and_term_changes(): void
    {
        $student = $this->createSchoolUser('student', $this->classe);
        $teacher = $this->createSchoolUser('teacher');
        DB::table('terms')->insert(['termID' => 27, 'termName' => 'Historical Term', 'active' => 'no']);
        $this->createGrade($student, $teacher, Term::findOrFail(27));
        $this->subject->certificateDepartments()->detach(1);
        Term::create(['termName' => 'Current Term', 'active' => 'yes']);

        $report = $this->actingAs($student)->get('/studentPage')->assertOk()
            ->assertSeeText('Historical Term')->assertSeeText('Current Term')->assertSeeText($this->subject->subjectName);
        $this->assertMatchesRegularExpression('/>\s*88\s*</', $report->getContent());
    }

    public function test_terms_can_start_from_none_and_switch_without_multiple_active_rows(): void
    {
        $first = Term::create(['termName' => 'First']);
        $second = Term::create(['termName' => 'Second']);

        foreach ([$first, $second, $second] as $term) {
            $this->post('/terms', ['termID' => $term->getKey()])->assertRedirect('/terms');
            $this->assertEquals([$term->getKey()], Term::where('active', 'yes')->pluck('termID')->all());
        }
    }

    public function test_failed_term_activation_rolls_back_deactivation(): void
    {
        $first = Term::create(['termName' => 'First', 'active' => 'yes']);
        $second = Term::create(['termName' => 'Second']);
        Term::updating(fn () => throw new RuntimeException('Synthetic term activation failure.'));

        $this->postJson('/terms', ['termID' => $second->getKey()])->assertServerError();

        $this->assertEquals([$first->getKey()], Term::where('active', 'yes')->pluck('termID')->all());
    }

    public function test_database_rejects_a_second_active_term(): void
    {
        Term::create(['termName' => 'First', 'active' => 'yes']);
        $this->expectException(UniqueConstraintViolationException::class);

        Term::create(['termName' => 'Second', 'active' => 'yes']);
    }

    public function test_grade_constraint_allows_teacher_attribution_for_multiple_students(): void
    {
        $teacher = $this->createSchoolUser('teacher');
        $term = Term::create(['termName' => 'Fixture Term']);
        $student = $this->createSchoolUser('student', $this->classe);
        $otherStudent = $this->createSchoolUser('student', $this->classe);
        $this->createGrade($student, $teacher, $term);
        $this->createGrade($otherStudent, $teacher, $term);
        $this->assertDatabaseCount('grade_user_classe_subject_terms', 4);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->createGrade($student, $teacher, $term);
    }

    public function test_database_rejects_duplicate_assignment_rows_in_each_table(): void
    {
        $teacher = $this->createSchoolUser('teacher');
        $base = ['userID' => $teacher->getKey()];
        $class = ['classeID' => $this->classe->getKey()];
        $subject = ['subjectID' => $this->subject->getKey()];

        foreach ([
            'classe_teachers' => $base + $class,
            'subject_teachers' => $base + $subject,
            'subject_teacher_classes' => $base + $class + $subject,
        ] as $table => $assignment) {
            DB::table($table)->insert($assignment);
            try {
                DB::table($table)->insert($assignment);
                $this->fail("A duplicate was accepted by {$table}.");
            } catch (UniqueConstraintViolationException) {
                $this->assertDatabaseCount($table, 1);
            }
        }
    }

    private function createClasse(string $room, int $capacity, int $count): Classe
    {
        return Classe::create([
            'languageID' => 1, 'sectionID' => 1, 'certificateDepartmentID' => 1, 'roomNbr' => $room,
            'nbrStud' => $count, 'maxNbrStud' => $capacity, 'schoolarYear' => '2026',
        ]);
    }

    private function createGrade(User $student, User $teacher, Term $term): Grade
    {
        $grade = Grade::create(['grade' => 88]);
        $context = [
            'gradeID' => $grade->getKey(), 'classeID' => $this->classe->getKey(),
            'subjectID' => $this->subject->getKey(), 'termID' => $term->getKey(),
        ];
        DB::table('grade_user_classe_subject_terms')->insert([
            $context + ['userID' => $student->getKey(), 'role' => 'student'],
            $context + ['userID' => $teacher->getKey(), 'role' => 'teacher'],
        ]);

        return $grade;
    }

    private function accountFields(string $name): array
    {
        return [
            'fName' => 'Fixture', 'lName' => 'Account', 'father' => 'Fixture', 'mother' => 'Fixture',
            'address' => 'Fixture Address', 'phone' => fake()->unique()->numerify('########'),
            'birthdate' => '2000-01-01', 'email' => $name.'@example.invalid', 'password' => 'fixture-only-password',
            'genderID' => $this->admin->genderID, 'nationalityID' => $this->admin->nationalityID,
        ];
    }
}
