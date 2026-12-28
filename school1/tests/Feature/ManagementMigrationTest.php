<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classe;
use App\Models\Subject;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\Support\CreatesSchoolUsers;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('schema')]
class ManagementMigrationTest extends TestCase
{
    use CreatesSchoolUsers;

    public function test_upgrade_snapshots_current_teacher_permissions_without_assigning_historical_years(): void
    {
        $paths = array_values(array_filter(glob(database_path('migrations/*.php')),
            fn (string $file) => basename($file) < '2026_12_26_000005_'));
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true, '--realpath' => true, '--path' => $paths]));
        DB::table('languages')->insert(['languageID' => 1, 'languageName' => 'Fixture']);
        DB::table('sections')->insert(['sectionID' => 1, 'sectionName' => 'A']);
        DB::table('certificates')->insert(['certificateID' => 1, 'certificateName' => 'Fixture']);
        DB::table('departments')->insert(['departmentID' => 1, 'departmentName' => 'Fixture', 'code' => 'FA']);
        DB::table('certificate_departments')->insert(['certificateDepartmentID' => 1, 'certificateID' => 1, 'departmentID' => 1]);
        $class = Classe::create([
            'roomNbr' => 'Fixture Room', 'languageID' => 1, 'sectionID' => 1, 'certificateDepartmentID' => 1,
            'schoolarYear' => '2026', 'nbrStud' => 0, 'maxNbrStud' => 3,
        ]);
        $subject = Subject::create(['subjectName' => 'Fixture']);
        $subject->certificateDepartments()->attach(1);
        $teacher = $this->createSchoolUser('teacher');
        $archived = $this->createSchoolUser('archived');
        foreach ([$teacher, $archived] as $account) {
            $account->classes()->attach($class->getKey(), ['subjectID' => $subject->getKey()]);
        }
        $old = AcademicYear::create(['name' => 'Previous', 'starts_on' => '2025-09-01', 'ends_on' => '2026-06-30']);
        $old->forceFill(['closed_at' => now()])->save();
        $current = AcademicYear::create(['name' => 'Current', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30']);
        DB::table('academic_calendar')->where('slot', 'school')->update(['activeAcademicYearID' => $current->getKey()]);

        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
        $this->assertDatabaseCount('teacher_year_assignments', 1);
        $this->assertDatabaseCount('subject_teacher_classes', 2);
        $this->assertDatabaseHas('teacher_year_assignments', [
            'academicYearID' => $current->getKey(), 'userID' => $teacher->getKey(),
            'classeID' => $class->getKey(), 'subjectID' => $subject->getKey(), 'created_at' => null, 'removed_at' => null,
        ]);
        $this->assertDatabaseMissing('teacher_year_assignments', ['academicYearID' => $old->getKey()]);
        $this->actingAs($teacher)->get(route('teacher.classe', [$class, $subject]))->assertOk();

        try {
            Artisan::call('migrate:rollback', ['--step' => 1, '--force' => true]);
            $this->fail('Rollback must preserve year-specific authorization records.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Management records exist', $exception->getMessage());
        }
        $this->assertTrue(Schema::hasTable('teacher_year_assignments'));
        $this->assertDatabaseCount('teacher_year_assignments', 1);
    }
}
