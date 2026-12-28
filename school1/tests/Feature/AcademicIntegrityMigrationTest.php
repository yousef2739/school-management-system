<?php

namespace Tests\Feature;

use App\Models\Classe;
use App\Models\Subject;
use App\Models\Term;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\Support\CreatesSchoolUsers;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('schema')]
class AcademicIntegrityMigrationTest extends TestCase
{
    use CreatesSchoolUsers;

    public function test_legacy_upgrade_preserves_academic_rows_and_reconciles_counts(): void
    {
        $fixture = $this->createLegacyRecords();

        $this->assertSame(0, Artisan::call('school:check-integrity'));
        $this->assertStringContainsString('Classes with a stale enrollment count', Artisan::output());
        $this->assertDatabaseHas('classes', ['classeID' => $fixture['class'], 'nbrStud' => 8]);

        $phaseTwo = array_values(array_filter(
            glob(database_path('migrations/*.php')),
            fn (string $path) => preg_match('/^2026_12_26_00000[1-3]_/', basename($path)),
        ));
        $this->assertSame(0, Artisan::call('migrate', ['--path' => $phaseTwo, '--realpath' => true, '--force' => true]));

        $this->assertDatabaseHas('classes', ['classeID' => $fixture['class'], 'nbrStud' => 1]);
        $this->assertDatabaseHas('users', ['userID' => $fixture['student'], 'image' => 'fixture.png']);
        $this->assertDatabaseHas('grades', ['gradeID' => 1, 'grade' => 81]);
        $this->assertDatabaseCount('grade_user_classe_subject_terms', 2);
        $this->assertDatabaseHas('subject_teacher_classes', ['userID' => $fixture['teacher'], 'classeID' => $fixture['class']]);
        $this->assertTrue(Schema::hasIndex('grade_user_classe_subject_terms', 'uq_student_grade_context', 'unique'));
        $this->assertTrue(Schema::hasIndex('terms', 'uq_single_active_term', 'unique'));
        $this->assertForeignKeysIntact();

        $this->assertSame(0, Artisan::call('migrate:rollback', ['--step' => 3, '--force' => true]));

        $this->assertFalse(Schema::hasColumn('terms', 'activeTermSlot'));
        $this->assertFalse(Schema::hasColumn('grade_user_classe_subject_terms', 'studentGradeSlot'));
        $this->assertDatabaseHas('classes', ['classeID' => $fixture['class'], 'nbrStud' => 1]);
        $this->assertDatabaseCount('grade_user_classe_subject_terms', 2);
        $this->assertForeignKeysIntact();
    }

    public function test_conflicting_legacy_rows_are_reported_and_left_untouched(): void
    {
        $fixture = $this->createLegacyRecords();
        DB::table('grade_user_classe_subject_terms')->insert($fixture['gradeContext'] + [
            'userID' => $fixture['student'], 'role' => 'student',
        ]);
        DB::table('subject_teacher_classes')->insert([
            'userID' => $fixture['teacher'], 'classeID' => $fixture['class'], 'subjectID' => $fixture['subject'],
        ]);
        Term::create(['termName' => 'Conflicting Term', 'active' => 'yes']);

        $this->assertSame(1, Artisan::call('school:check-integrity'));
        $output = Artisan::output();
        $this->assertStringContainsString('Duplicate student grade groups', $output);
        $this->assertStringContainsString('Duplicate teacher/class/subject groups', $output);
        $this->assertStringContainsString('Active terms when more than one is active', $output);
        $this->assertStringContainsString('Blocks migration', $output);

        try {
            Artisan::call('migrate', ['--force' => true]);
            $this->fail('Conflicting legacy rows must stop the migration.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Academic integrity migration stopped', $exception->getMessage());
        }

        $this->assertFalse(Schema::hasColumn('terms', 'activeTermSlot'));
        $this->assertFalse(Schema::hasColumn('grade_user_classe_subject_terms', 'studentGradeSlot'));
        $this->assertDatabaseCount('grade_user_classe_subject_terms', 3);
        $this->assertDatabaseCount('subject_teacher_classes', 2);
        $this->assertDatabaseHas('classes', ['classeID' => $fixture['class'], 'nbrStud' => 8]);
    }

    public function test_required_image_rollback_refuses_to_change_existing_null_profiles(): void
    {
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
        $student = $this->createSchoolUser('student', null, ['image' => null]);
        $optionalImage = require database_path('migrations/2026_12_26_000001_make_user_images_optional.php');

        try {
            $optionalImage->down();
            $this->fail('The rollback must preserve optional images.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('users have no image', $exception->getMessage());
        }
        $this->assertDatabaseHas('users', ['userID' => $student->getKey(), 'image' => null]);
    }

    private function assertForeignKeysIntact(): void
    {
        $this->assertTrue(collect(Schema::getForeignKeys('grade_user_classe_subject_terms'))
            ->contains(fn (array $key) => $key['foreign_table'] === 'users' && $key['foreign_columns'] === ['userID']));

        if (DB::connection()->getDriverName() === 'sqlite') {
            $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
        }
    }

    private function createLegacyRecords(): array
    {
        $legacy = array_values(array_filter(
            glob(database_path('migrations/*.php')),
            fn (string $path) => basename($path) < '2026_12_26',
        ));
        $this->assertSame(0, Artisan::call('migrate', ['--path' => $legacy, '--realpath' => true, '--force' => true]));

        DB::table('languages')->insert(['languageID' => 1, 'languageName' => 'Fixture']);
        DB::table('sections')->insert(['sectionID' => 1, 'sectionName' => 'A']);
        DB::table('certificates')->insert(['certificateID' => 1, 'certificateName' => 'Fixture']);
        DB::table('departments')->insert(['departmentID' => 1, 'departmentName' => 'Fixture', 'code' => 'FA']);
        DB::table('certificate_departments')->insert(['certificateDepartmentID' => 1, 'certificateID' => 1, 'departmentID' => 1]);
        $classe = Classe::create([
            'languageID' => 1, 'sectionID' => 1, 'certificateDepartmentID' => 1, 'roomNbr' => 'Room A',
            'nbrStud' => 8, 'maxNbrStud' => 3, 'schoolarYear' => '2026',
        ]);
        $subject = Subject::create(['subjectName' => 'Fixture Subject']);
        $subject->certificateDepartments()->attach(1);
        $term = Term::create(['termName' => 'Fixture Term', 'active' => 'yes']);
        $teacher = $this->createSchoolUser('teacher');
        $student = $this->createSchoolUser('student', $classe, ['image' => 'fixture.png']);
        $teacher->classes()->attach($classe->getKey(), ['subjectID' => $subject->getKey()]);

        DB::table('grades')->insert(['gradeID' => 1, 'grade' => 81]);
        $gradeContext = [
            'gradeID' => 1, 'classeID' => $classe->getKey(), 'subjectID' => $subject->getKey(), 'termID' => $term->getKey(),
        ];
        DB::table('grade_user_classe_subject_terms')->insert([
            $gradeContext + ['userID' => $student->getKey(), 'role' => 'student'],
            $gradeContext + ['userID' => $teacher->getKey(), 'role' => 'teacher'],
        ]);

        return [
            'class' => $classe->getKey(), 'subject' => $subject->getKey(),
            'student' => $student->getKey(), 'teacher' => $teacher->getKey(), 'gradeContext' => $gradeContext,
        ];
    }
}
