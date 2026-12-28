<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classe;
use App\Models\Term;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\Support\CreatesSchoolUsers;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('schema')]
class AcademicStructureMigrationTest extends TestCase
{
    use CreatesSchoolUsers;

    public function test_upgrade_snapshots_only_known_current_classes_and_keeps_unattributed_history(): void
    {
        $phaseThree = '2026_12_26_000004_create_academic_structure.php';
        $paths = array_values(array_filter(glob(database_path('migrations/*.php')),
            fn (string $file) => basename($file) < $phaseThree));
        $this->assertSame(0, Artisan::call('migrate', ['--path' => $paths, '--realpath' => true, '--force' => true]));

        DB::table('languages')->insert(['languageID' => 1, 'languageName' => 'Fixture']);
        DB::table('sections')->insert(['sectionID' => 1, 'sectionName' => 'A']);
        DB::table('certificates')->insert(['certificateID' => 1, 'certificateName' => 'Fixture']);
        DB::table('departments')->insert(['departmentID' => 1, 'departmentName' => 'Fixture', 'code' => 'FA']);
        DB::table('certificate_departments')->insert(['certificateDepartmentID' => 1, 'certificateID' => 1, 'departmentID' => 1]);
        $base = ['languageID' => 1, 'sectionID' => 1, 'certificateDepartmentID' => 1, 'nbrStud' => 0, 'maxNbrStud' => 2];
        $old = Classe::create($base + ['roomNbr' => 'Old class', 'schoolarYear' => '2023']);
        $current = Classe::create($base + ['roomNbr' => 'Current class', 'schoolarYear' => '2026']);
        $student = $this->createSchoolUser('student', $current);
        $teacher = $this->createSchoolUser('teacher');
        $this->createSchoolUser('student');
        $term = Term::create(['termName' => 'Unassigned Legacy Term', 'active' => 'yes']);
        DB::table('subjects')->insert(['subjectID' => 1, 'subjectName' => 'Fixture Subject']);
        DB::table('grades')->insert(['gradeID' => 1, 'grade' => 78]);
        $context = ['gradeID' => 1, 'classeID' => $old->getKey(), 'subjectID' => 1, 'termID' => $term->getKey()];
        DB::table('grade_user_classe_subject_terms')->insert([
            $context + ['userID' => $student->getKey(), 'role' => 'student'],
            $context + ['userID' => $teacher->getKey(), 'role' => 'teacher'],
        ]);

        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
        $this->assertDatabaseCount('student_enrollments', 1);
        $this->assertDatabaseHas('student_enrollments', [
            'userID' => $student->getKey(), 'classeID' => $current->getKey(),
            'source' => 'legacy_snapshot', 'started_at' => null, 'ended_at' => null, 'academicYearID' => null,
        ]);
        $this->assertDatabaseCount('academic_years', 0);
        $this->assertDatabaseCount('academic_year_terms', 0);
        $this->assertDatabaseCount('grade_enrollments', 0);
        $this->assertDatabaseHas('terms', ['termID' => $term->getKey(), 'active' => 'yes']);
        $this->assertDatabaseHas('grades', ['gradeID' => 1, 'grade' => 78]);
        $this->assertDatabaseHas('grade_user_classe_subject_terms', $context + ['userID' => $teacher->getKey(), 'role' => 'teacher']);
        $this->actingAs($student)->get('/studentPage')->assertOk()->assertSeeText('Unassigned Legacy Term');

        $this->assertSame(0, Artisan::call('migrate:rollback', ['--step' => 2, '--force' => true]));
        $this->assertFalse(Schema::hasTable('student_enrollments'));
        $this->assertDatabaseHas('users', ['userID' => $student->getKey(), 'classeID' => $current->getKey()]);
        $this->assertDatabaseCount('grade_user_classe_subject_terms', 2);
    }

    public function test_schema_rollback_refuses_to_remove_recorded_academic_history(): void
    {
        $paths = array_values(array_filter(glob(database_path('migrations/*.php')),
            fn (string $file) => basename($file) < '2026_12_26_000005_'));
        $this->assertSame(0, Artisan::call('migrate', ['--path' => $paths, '--realpath' => true, '--force' => true]));
        $year = AcademicYear::create(['name' => 'Fixture Year', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30']);
        try {
            Artisan::call('migrate:rollback', ['--step' => 1, '--force' => true]);
            $this->fail('Rollback must retain recorded academic history.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Academic history exists', $exception->getMessage());
        }
        $this->assertTrue(Schema::hasTable('student_enrollments'));
        $this->assertDatabaseHas('academic_years', ['academicYearID' => $year->getKey(), 'name' => 'Fixture Year']);
    }
}
