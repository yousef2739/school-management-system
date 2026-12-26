<?php

namespace Tests\Feature;

use App\Models\Classe;
use App\Models\GradeUserClasseSubjectTerm;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\CreatesSchoolUsers;
use Tests\TestCase;

class GradeAuthorizationTest extends TestCase
{
    use CreatesSchoolUsers, RefreshDatabase;

    private Classe $classe;
    private Subject $subject;
    private Term $term;
    private User $teacher;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('languages')->insert(['languageID' => 1, 'languageName' => 'Fixture']);
        DB::table('sections')->insert(['sectionID' => 1, 'sectionName' => 'A']);
        DB::table('certificates')->insert(['certificateID' => 1, 'certificateName' => 'Fixture']);
        DB::table('departments')->insert(['departmentID' => 1, 'departmentName' => 'Fixture', 'code' => 'FA']);
        DB::table('certificate_departments')->insert(['certificateDepartmentID' => 1, 'certificateID' => 1, 'departmentID' => 1]);

        $this->classe = $this->createClasse('Room 1');
        $this->subject = Subject::create(['subjectName' => 'Fixture Subject']);
        $this->subject->certificateDepartments()->attach(1);
        $this->term = Term::create(['termName' => 'Fixture Term', 'active' => 'yes']);
        $this->teacher = $this->createSchoolUser('teacher');
        $this->student = $this->createSchoolUser('student', $this->classe);
        $this->assignTeacher($this->teacher, $this->classe, $this->subject);
    }

    public static function boundaryGrades(): array
    {
        return ['zero' => [0], 'full marks' => [100]];
    }

    #[DataProvider('boundaryGrades')]
    public function test_assigned_teacher_can_save_a_grade_and_read_it_back(int $grade): void
    {
        $this->actingAs($this->teacher)->get($this->rosterUrl())
            ->assertOk()->assertSee($this->gradeUrl())->assertSeeText($this->term->termName);

        $this->post($this->gradeUrl(), $this->payload(['grade' => $grade]))->assertRedirect(route('teacher'));
        $this->assertDatabaseHas('grades', ['grade' => $grade]);
        $gradeId = DB::table('grades')->value('gradeID');
        $context = [
            'gradeID' => $gradeId,
            'classeID' => $this->classe->getKey(),
            'subjectID' => $this->subject->getKey(),
            'termID' => $this->term->getKey(),
        ];
        $this->assertDatabaseHas('grade_user_classe_subject_terms', $context + ['userID' => $this->student->getKey(), 'role' => 'student']);
        $this->assertDatabaseHas('grade_user_classe_subject_terms', $context + ['userID' => $this->teacher->getKey(), 'role' => 'teacher']);
        $this->assertDatabaseCount('grade_user_classe_subject_terms', 2);
        $this->get($this->rosterUrl())->assertOk()->assertSee('value="'.$grade.'"', false)
            ->assertDontSee($this->gradeUrl());

        $report = $this->actingAs($this->student)->get('/studentPage')->assertOk()->assertSeeText($this->subject->subjectName);
        $this->assertMatchesRegularExpression('/>\s*'.$grade.'\s*</', $report->getContent());
    }

    public function test_guest_and_non_teacher_roles_cannot_submit_grades(): void
    {
        $this->postJson($this->gradeUrl(), $this->payload())->assertUnauthorized();

        foreach ([$this->student, $this->createSchoolUser('admin')] as $user) {
            $this->actingAs($user)->postJson($this->gradeUrl(), $this->payload())->assertForbidden();
            $this->postJson('/addGrade/999/999/999', $this->payload())->assertForbidden();
            $this->get($this->rosterUrl())->assertForbidden();
        }

        $this->assertNoGrades();
    }

    public function test_teacher_must_be_assigned_to_the_exact_class_and_subject(): void
    {
        $otherClass = $this->createClasse('Room 2');
        $otherSubject = Subject::create(['subjectName' => 'Other Subject']);
        $otherSubject->certificateDepartments()->attach(1);
        $teacher = $this->createSchoolUser('teacher');
        $this->assignTeacher($teacher, $otherClass, $this->subject);
        $this->assignTeacher($teacher, $this->classe, $otherSubject);

        $this->actingAs($teacher)->get($this->rosterUrl())->assertForbidden();
        $this->postJson($this->gradeUrl(), $this->payload())->assertForbidden();
        $this->assertNoGrades();
    }

    public function test_teacher_cannot_grade_non_students_or_students_outside_the_class(): void
    {
        $otherClass = $this->createClasse('Room 2');
        $this->actingAs($this->teacher);

        foreach ([
            $this->createSchoolUser('teacher', $this->classe),
            $this->createSchoolUser('student', $otherClass),
            $this->createSchoolUser('student'),
        ] as $target) {
            $this->postJson($this->gradeUrl($target), $this->payload())->assertForbidden();
        }

        $this->assertNoGrades();
    }

    public function test_an_assignment_cannot_override_the_class_curriculum(): void
    {
        $this->subject->certificateDepartments()->detach(1);

        $this->actingAs($this->teacher)->get($this->rosterUrl())->assertForbidden();
        $this->postJson($this->gradeUrl(), $this->payload())->assertForbidden();
        $this->assertNoGrades();
    }

    public static function invalidGrades(): array
    {
        return [
            'negative' => [-1],
            'above maximum' => [101],
            'decimal' => ['80.5'],
            'nonnumeric' => ['invalid'],
            'missing' => [null],
        ];
    }

    #[DataProvider('invalidGrades')]
    public function test_invalid_grades_create_no_records(mixed $grade): void
    {
        $this->actingAs($this->teacher)->postJson($this->gradeUrl(), $this->payload(['grade' => $grade]))
            ->assertUnprocessable()->assertJsonValidationErrors('grade');
        $this->assertNoGrades();
    }

    public function test_inactive_and_unknown_terms_are_rejected_even_while_another_term_is_active(): void
    {
        $inactive = Term::create(['termName' => 'Inactive Fixture Term', 'active' => 'no']);
        $this->actingAs($this->teacher);

        foreach ([$inactive->getKey(), $inactive->getKey() + 1, null] as $termId) {
            $this->postJson($this->gradeUrl(), $this->payload(['termID' => $termId]))
                ->assertUnprocessable()->assertJsonValidationErrors('termID');
        }

        $this->assertNoGrades();
    }

    public function test_roster_remains_viewable_when_grade_entry_is_closed(): void
    {
        $this->term->update(['active' => 'no']);

        $this->actingAs($this->teacher)->get($this->rosterUrl())->assertOk()
            ->assertSeeText('Grade entry is unavailable until an academic term is active.')
            ->assertDontSee($this->gradeUrl());
        $this->postJson($this->gradeUrl(), $this->payload())
            ->assertUnprocessable()->assertJsonValidationErrors('termID');
        $this->assertNoGrades();
    }

    public function test_repeated_submission_preserves_the_original_grade(): void
    {
        $this->actingAs($this->teacher)->post($this->gradeUrl(), $this->payload())->assertRedirect(route('teacher'));
        $this->postJson($this->gradeUrl(), $this->payload(['grade' => 86]))
            ->assertUnprocessable()->assertJsonValidationErrors('grade');

        $this->assertDatabaseHas('grades', ['grade' => 85]);
        $this->assertDatabaseCount('grades', 1);
        $this->assertDatabaseCount('grade_user_classe_subject_terms', 2);
    }

    public function test_grade_submission_requires_a_csrf_token(): void
    {
        $this->actingAs($this->teacher);
        $this->app->instance('env', 'local');

        $this->post($this->gradeUrl(), $this->payload())->assertStatus(419);
        $this->assertNoGrades();

        $this->post($this->gradeUrl(), $this->payload(['_token' => session()->token()]))
            ->assertRedirect(route('teacher'));
        $this->assertDatabaseCount('grades', 1);
    }

    public function test_failed_grade_attribution_rolls_back_the_entire_submission(): void
    {
        GradeUserClasseSubjectTerm::creating(function (GradeUserClasseSubjectTerm $link): void {
            if ($link->role === 'teacher') {
                throw new RuntimeException('Synthetic grade attribution failure.');
            }
        });

        $this->actingAs($this->teacher)->postJson($this->gradeUrl(), $this->payload())->assertServerError();
        $this->assertNoGrades();
    }

    private function createClasse(string $room): Classe
    {
        return Classe::create([
            'languageID' => 1,
            'sectionID' => 1,
            'certificateDepartmentID' => 1,
            'roomNbr' => $room,
            'nbrStud' => 0,
            'maxNbrStud' => 30,
            'schoolarYear' => '2026',
        ]);
    }

    private function assignTeacher(User $teacher, Classe $classe, Subject $subject): void
    {
        $teacher->classes()->attach($classe->getKey(), ['subjectID' => $subject->getKey()]);
    }

    private function gradeUrl(?User $student = null): string
    {
        return route('grades.store', [$student ?? $this->student, $this->classe, $this->subject]);
    }

    private function rosterUrl(): string
    {
        return '/classe/'.$this->classe->getKey().'/'.$this->subject->getKey();
    }

    private function payload(array $overrides = []): array
    {
        return array_replace(['grade' => 85, 'termID' => $this->term->getKey()], $overrides);
    }

    private function assertNoGrades(): void
    {
        $this->assertDatabaseCount('grades', 0);
        $this->assertDatabaseCount('grade_user_classe_subject_terms', 0);
    }
}
