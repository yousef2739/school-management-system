<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classe;
use App\Models\Grade;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesSchoolUsers;
use Tests\TestCase;

class AcademicReportingTest extends TestCase
{
    use CreatesSchoolUsers, RefreshDatabase;

    private User $admin;
    private User $teacher;
    private User $otherTeacher;
    private User $student;
    private User $otherStudent;
    private AcademicYear $year;
    private Term $term;
    private Classe $room;
    private Classe $otherRoom;
    private Subject $subject;
    private Subject $otherSubject;

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('languages')->insert(['languageID' => 1, 'languageName' => 'Fixture']);
        DB::table('sections')->insert(['sectionID' => 1, 'sectionName' => 'A']);
        DB::table('certificates')->insert(['certificateID' => 1, 'certificateName' => 'Fixture']);
        DB::table('departments')->insert(['departmentID' => 1, 'departmentName' => 'Fixture', 'code' => 'FR']);
        DB::table('certificate_departments')->insert(['certificateDepartmentID' => 1, 'certificateID' => 1, 'departmentID' => 1]);
        $this->admin = $this->createSchoolUser('admin');
        $this->teacher = $this->createSchoolUser('teacher');
        $this->otherTeacher = $this->createSchoolUser('teacher');
        $this->year = AcademicYear::create(['name' => 'Test Academic Year', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30']);
        $this->term = Term::create(['termName' => 'Autumn Term', 'active' => 'yes']);
        $this->year->terms()->attach($this->term, ['starts_on' => '2026-09-01', 'ends_on' => '2026-12-31']);
        DB::table('academic_calendar')->where('slot', 'school')->update(['activeAcademicYearID' => $this->year->getKey()]);
        $this->room = $this->room('Room A');
        $this->otherRoom = $this->room('Room B');
        $this->subject = Subject::create(['subjectName' => 'Algebra']);
        $this->otherSubject = Subject::create(['subjectName' => 'Offsite Writing']);
        $this->subject->certificateDepartments()->attach(1);
        $this->otherSubject->certificateDepartments()->attach(1);
        $this->student = $this->enroll($this->room, 'ZeroStudent');
        $this->enroll($this->room, 'Missing');
        $this->otherStudent = $this->enroll($this->otherRoom, 'Private');
        $this->assign($this->teacher, $this->room, $this->subject);
        $this->assign($this->otherTeacher, $this->room, $this->subject);
        $this->assign($this->otherTeacher, $this->otherRoom, $this->otherSubject);
        $this->mark($this->student, $this->room, $this->subject, 0);
        $this->mark($this->otherStudent, $this->otherRoom, $this->otherSubject, 84);
    }

    public function test_dashboard_uses_live_rosters_and_counts_co_taught_zero_once(): void
    {
        $this->createSchoolUser('archived');
        $this->room('Unused room');
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()
            ->assertDontSee('1,294')->assertDontSee('Hizrian')
            ->assertSeeText('Test Academic Year')->assertSeeText('Autumn Term')->assertSeeText('2 submitted · 1 missing')
            ->assertViewHas('cards', [
                'Active students' => 3, 'Active teachers' => 2, 'Active classes' => 2, 'Active subjects' => 2,
            ])
            ->assertViewHas('capacity', fn ($rows) => (int) $rows->getCollection()->firstWhere('roomNbr', 'Room A')->enrolled === 2)
            ->assertViewHas('trend', fn ($rows) => $rows->count() === 1 && (int) $rows->first()->students === 3)
            ->assertViewHas('performance', fn ($rows) => (float) $rows->firstWhere('subject_name', 'Algebra')->average === 0.0);
    }

    public function test_teacher_dashboard_report_and_roster_keep_unauthorized_data_private(): void
    {
        $this->actingAs($this->teacher)->get(route('teacher'))->assertOk()->assertSeeText('Algebra')
            ->assertDontSeeText('Offsite Writing')->assertViewHas('assignments', fn ($rows) => $rows->count() === 1
                && (int) $rows->first()->enrolled === 2 && (int) $rows->first()->submitted === 1
                && (int) $rows->first()->missing === 1 && (float) $rows->first()->average === 0.0);
        $this->get(route('teacher.classe', [$this->room, $this->subject]))->assertOk()
            ->assertSeeText('Missing')->assertSee('value="0"', false);
        $this->get(route('teacher.classe', [$this->otherRoom, $this->otherSubject]))->assertForbidden();
        $report = $this->get(route('teacher.report', ['format' => 'csv', 'class' => $this->otherRoom->getKey()]));
        $report->assertOk()->assertDownload('teaching-progress.csv');
        $this->assertStringContainsString('Algebra', $report->streamedContent());
        $this->assertStringNotContainsString('Offsite Writing', $report->streamedContent());
        $this->assertStringNotContainsString($this->otherStudent->email, $report->streamedContent());
    }

    public function test_student_dashboard_and_transcript_are_personal_and_legacy_grades_stay_separate(): void
    {
        $legacyTerm = Term::create(['termName' => 'Unknown Calendar']);
        $this->mark($this->student, $this->room, $this->otherSubject, 57, $legacyTerm, false);
        $this->actingAs($this->student)->get(route('student.portal'))->assertOk()
            ->assertSeeText('Personal performance trend')->assertSeeText('Unknown Calendar')
            ->assertSeeText('Legacy records without a verified academic year')->assertDontSeeText('84')
            ->assertViewHas('average', 0.0);
        $this->get(route('student.transcript', ['student' => $this->otherStudent->getKey()]))->assertOk()
            ->assertSeeText('Algebra')->assertDontSeeText('Offsite Writing')->assertDontSeeText('Unknown Calendar');
        $this->get(route('student.transcript', ['period' => 'legacy', 'format' => 'print']))->assertOk()
            ->assertSeeText('Unknown Calendar')->assertSeeText('57')->assertDontSee('Download CSV');
        $export = $this->get(route('student.transcript', ['format' => 'csv']));
        $export->assertOk()->assertDownload('transcript.csv');
        $this->assertStringContainsString('Algebra,0', $export->streamedContent());
        $this->assertStringNotContainsString('Offsite Writing', $export->streamedContent());
    }

    public function test_year_reports_include_closed_enrollment_and_exclude_unverified_grade_provenance(): void
    {
        Term::create(['termName' => $this->term->termName]);
        $enrollment = $this->student->enrollments()->sole();
        $enrollment->update(['is_current' => false, 'ended_at' => '2026-10-01 12:00:00']);
        $this->student->update(['classeID' => null, 'role' => 'archived']);
        $this->mark($this->student, $this->room, $this->otherSubject, 57, $this->term, false);
        $this->actingAs($this->admin)->get(route('reports.school', ['report' => 'enrollment', 'class' => $this->room->getKey()]))
            ->assertOk()->assertSeeText('ZeroStudent')->assertSeeText('Closed')->assertDontSeeText('Private');
        $filters = ['report' => 'performance', 'academic_year' => $this->year->getKey(), 'term' => $this->term->getKey(),
            'class' => $this->room->getKey(), 'subject' => $this->subject->getKey(), 'format' => 'print'];
        $this->get(route('reports.school', ['report' => 'performance']))->assertOk()
            ->assertSeeText('Autumn Term · Test Academic Year')->assertSeeText('Autumn Term · Legacy');
        $this->get(route('reports.school', $filters))->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->count() === 1 && (float) $rows->first()->average === 0.0)
            ->assertDontSeeText('Offsite Writing');
        $this->get(route('reports.school', ['report' => 'performance', 'class' => $this->room->getKey(), 'period' => 'legacy']))
            ->assertOk()->assertViewHas('rows', fn ($rows) => $rows->count() === 1 && $rows->first()->subject_name === 'Offsite Writing'
                && (int) $rows->first()->average === 57);
        $this->get(route('reports.transcript', $this->student))->assertOk()->assertSeeText('ZeroStudent')->assertSeeText('Algebra');
    }

    public function test_assignment_report_filters_and_keeps_removed_history(): void
    {
        DB::table('teacher_year_assignments')->where('userID', $this->teacher->getKey())->update(['removed_at' => now()]);
        $this->actingAs($this->admin)->get(route('reports.school', [
            'report' => 'assignments', 'academic_year' => $this->year->getKey(), 'subject' => $this->subject->getKey(),
        ]))->assertOk()->assertSeeText('Removed')->assertViewHas('rows', fn ($rows) => $rows->count() === 2);
        $this->actingAs($this->teacher)->get(route('teacher'))->assertOk()->assertSeeText('No teaching assignments.');
    }

    public function test_reports_enforce_roles_for_html_print_and_downloads(): void
    {
        $this->get(route('reports.index'))->assertRedirect(route('login'));
        foreach (['html', 'print', 'csv'] as $format) {
            $this->actingAs($this->teacher)->get(route('reports.school', ['report' => 'performance', 'format' => $format]))->assertForbidden();
            $this->get(route('reports.transcript', [$this->student, 'format' => $format]))->assertForbidden();
            $this->get(route('student.transcript', ['format' => $format]))->assertForbidden();
            $this->actingAs($this->student)->get(route('reports.transcript', [$this->otherStudent, 'format' => $format]))->assertForbidden();
            $this->get(route('teacher.report', ['format' => $format]))->assertForbidden();
        }
    }

    public function test_csv_neutralizes_formulas_and_exports_only_required_fields(): void
    {
        $this->student->update(['fName' => ' =1+1",+2', 'lName' => '＠fixture']);
        $report = $this->actingAs($this->admin)->get(route('reports.school', [
            'report' => 'enrollment', 'class' => $this->room->getKey(), 'format' => 'csv',
        ]));
        $report->assertOk()->assertDownload('enrollment.csv')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $report->headers->get('Cache-Control'));
        $body = $report->streamedContent();
        $rows = array_map(fn ($line) => str_getcsv($line, ',', '"', ''), explode("\n", trim($body)));
        $this->assertSame([8, 8, 8], array_map('count', $rows));
        $this->assertContains('[text]  =1+1",+2', array_column($rows, 3));
        $this->assertContains('[text] ＠fixture', array_column($rows, 4));
        $this->assertStringNotContainsString($this->student->email, $body);
        $this->assertStringNotContainsString($this->student->address, $body);
    }

    public function test_dashboard_query_counts_stay_bounded_with_more_assignments(): void
    {
        $this->actingAs($this->admin);
        $first = $this->queryCount(route('admin.dashboard'));
        for ($index = 1; $index <= 24; $index++) {
            $this->assign($this->teacher, $this->room('Extra '.$index), $this->subject);
        }
        $this->assertSame($first, $this->queryCount(route('admin.dashboard')));
        $this->assertLessThanOrEqual(15, $first);
        $this->actingAs($this->teacher);
        $this->assertLessThanOrEqual(8, $this->queryCount(route('teacher')));
        $this->actingAs($this->student);
        $this->assertLessThanOrEqual(12, $this->queryCount(route('student.portal')));
    }

    public function test_no_active_term_or_matching_records_render_without_fabricated_progress(): void
    {
        $this->term->update(['active' => 'no']);
        $this->actingAs($this->teacher)->get(route('teacher'))->assertOk()->assertSeeText('No active term')
            ->assertViewHas('assignments', fn ($rows) => $rows->first()->submitted === null && $rows->first()->missing === null);
        $this->actingAs($this->admin)->get(route('reports.school', ['report' => 'performance', 'term' => 987654]))
            ->assertOk()->assertSeeText('No records match these filters.');
        $this->getJson(route('reports.school', ['report' => 'performance', 'academic_year' => $this->year->getKey(), 'period' => 'legacy']))
            ->assertUnprocessable()->assertJsonValidationErrors('academic_year');
    }

    private function queryCount(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $this->get($url)->assertOk();

            return count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
        }
    }

    private function room(string $name): Classe
    {
        return Classe::create(['roomNbr' => $name, 'languageID' => 1, 'sectionID' => 1, 'certificateDepartmentID' => 1,
            'schoolarYear' => '2026', 'nbrStud' => 99, 'maxNbrStud' => 4]);
    }

    private function enroll(Classe $class, string $firstName): User
    {
        $student = $this->createSchoolUser('student', $class, ['fName' => $firstName]);
        $student->enrollments()->create([
            'classeID' => $class->getKey(), 'academicYearID' => $this->year->getKey(), 'started_at' => '2026-09-05 12:00:00',
        ]);

        return $student;
    }

    private function assign(User $teacher, Classe $class, Subject $subject): void
    {
        DB::table('teacher_year_assignments')->insert([
            'academicYearID' => $this->year->getKey(), 'userID' => $teacher->getKey(), 'classeID' => $class->getKey(), 'subjectID' => $subject->getKey(),
        ]);
    }

    private function mark(User $student, Classe $class, Subject $subject, int $value, ?Term $term = null, bool $verified = true): void
    {
        $grade = Grade::create(['grade' => $value]);
        $record = ['gradeID' => $grade->getKey(), 'classeID' => $class->getKey(), 'subjectID' => $subject->getKey(),
            'termID' => ($term ?? $this->term)->getKey()];
        DB::table('grade_user_classe_subject_terms')->insert([
            $record + ['userID' => $student->getKey(), 'role' => 'student'],
            $record + ['userID' => $this->teacher->getKey(), 'role' => 'teacher'],
        ]);
        if ($verified) {
            DB::table('grade_enrollments')->insert(['gradeID' => $grade->getKey(), 'enrollmentID' => $student->enrollments()->sole()->getKey()]);
        }
    }
}
