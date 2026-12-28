<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class AcademicReports
{
    public const TYPES = [
        'enrollment' => 'Student enrollment',
        'performance' => 'Class performance',
        'assignments' => 'Teacher assignments',
    ];

    public const FILTERS = [
        'enrollment' => ['academic_year', 'class'],
        'performance' => ['academic_year', 'term', 'class', 'subject'],
        'assignments' => ['academic_year', 'class', 'subject'],
        'transcript' => ['academic_year', 'term', 'class', 'subject'],
    ];

    public function __construct(private AcademicAnalytics $analytics) {}

    public function report(string $report, array $filters, ?int $studentId = null): array
    {
        return match ($report) {
            'enrollment' => $this->enrollments($filters),
            'assignments' => $this->assignments($filters),
            'performance' => [$this->analytics->performance($this->gradeRows($filters)), [
                'academic_year' => 'Academic year', 'term_name' => 'Term', 'class_name' => 'Class',
                'subject_name' => 'Subject', 'submitted' => 'Recorded grades', 'average' => 'Average',
            ]],
            'transcript' => [$this->transcript($studentId, $filters), [
                'academic_year' => 'Academic year', 'term_name' => 'Term', 'class_name' => 'Class',
                'subject_name' => 'Subject', 'grade' => 'Grade',
            ]],
        };
    }

    public function transcript(int $studentId, array $filters): Builder
    {
        return $this->gradeRows($filters)->where('link.userID', $studentId)
            ->select('year.name as academic_year', 'term.termName as term_name', 'room.roomNbr as class_name',
                'subject.subjectName as subject_name', 'result.grade', 'link.termID', 'link.subjectID', 'link.classeID',
                'year.academicYearID', 'calendar_term.starts_on as term_start')
            ->orderBy('year.starts_on')->orderBy('calendar_term.starts_on')->orderBy('term.termID')->orderBy('subject.subjectName')
            ->orderBy('link.gradeUserClasseSubjectTermID');
    }

    public function filters(string $report, array $filters): array
    {
        return Arr::only($filters, [...self::FILTERS[$report], 'period', 'format']);
    }

    private function gradeRows(array $filters): Builder
    {
        return $this->filter($this->analytics->grades(), $filters, [
            'academic_year' => 'year.academicYearID', 'term' => 'term.termID', 'class' => 'room.classeID', 'subject' => 'subject.subjectID',
        ]);
    }

    public function enrollments(array $filters, ?int $studentId = null): array
    {
        $query = DB::table('student_enrollments as enrollment')
            ->join('users as person', 'person.userID', '=', 'enrollment.userID')
            ->join('classes as room', 'room.classeID', '=', 'enrollment.classeID')
            ->leftJoin('academic_years as year', 'year.academicYearID', '=', 'enrollment.academicYearID')
            ->when($studentId !== null, fn (Builder $query) => $query->where('enrollment.userID', $studentId));
        $this->filter($query, $filters, ['academic_year' => 'year.academicYearID', 'class' => 'room.classeID']);
        $query->select('year.name as academic_year', 'room.roomNbr as class_name', 'enrollment.userID as student_id',
            'person.fName as first_name', 'person.lName as last_name', 'enrollment.started_at', 'enrollment.ended_at')
            ->selectRaw("CASE WHEN enrollment.is_current = 1 THEN 'Current' ELSE 'Closed' END as status")
            ->orderByDesc('year.starts_on')->orderBy('room.roomNbr')->orderBy('person.lName')->orderBy('person.fName')
            ->orderBy('enrollment.enrollmentID');

        return [$query, [
            'academic_year' => 'Academic year', 'class_name' => 'Class', 'student_id' => 'Student ID', 'first_name' => 'First name',
            'last_name' => 'Last name', 'started_at' => 'Started', 'ended_at' => 'Ended', 'status' => 'Status',
        ]];
    }

    private function assignments(array $filters): array
    {
        $legacy = ($filters['period'] ?? null) === 'legacy';
        $table = $legacy ? 'subject_teacher_classes' : 'teacher_year_assignments';
        $query = DB::table($table.' as assignment')
            ->join('users as person', 'person.userID', '=', 'assignment.userID')
            ->join('classes as room', 'room.classeID', '=', 'assignment.classeID')
            ->join('subjects as subject', 'subject.subjectID', '=', 'assignment.subjectID')
            ->select('assignment.userID as teacher_id', 'person.fName as first_name', 'person.lName as last_name',
                'room.roomNbr as class_name', 'subject.subjectName as subject_name');
        $columns = ['class' => 'room.classeID', 'subject' => 'subject.subjectID'];
        if ($legacy) {
            $query->selectRaw("NULL as academic_year, NULL as assigned_at, NULL as removed_at, 'Legacy' as status");
        } else {
            $query->join('academic_years as year', 'year.academicYearID', '=', 'assignment.academicYearID')
                ->addSelect('year.name as academic_year', 'assignment.created_at as assigned_at', 'assignment.removed_at')
                ->selectRaw("CASE WHEN assignment.removed_at IS NOT NULL THEN 'Removed' WHEN year.closed_at IS NOT NULL THEN 'Historical' WHEN person.role = 'archived' THEN 'Archived' ELSE 'Assigned' END as status")
                ->orderByDesc('year.starts_on');
            $columns['academic_year'] = 'year.academicYearID';
        }
        $this->filter($query, $filters, $columns);
        $query->orderBy('room.roomNbr')->orderBy('subject.subjectName')->orderBy('person.lName')
            ->orderBy($legacy ? 'assignment.subjectTeacherClasseID' : 'assignment.assignmentID');

        return [$query, [
            'academic_year' => 'Academic year', 'teacher_id' => 'Teacher ID', 'first_name' => 'First name', 'last_name' => 'Last name',
            'class_name' => 'Class', 'subject_name' => 'Subject', 'assigned_at' => 'Assigned', 'removed_at' => 'Removed', 'status' => 'Status',
        ]];
    }

    private function filter(Builder $query, array $filters, array $columns): Builder
    {
        if (isset($columns['academic_year'])) {
            if (($filters['period'] ?? null) === 'legacy') {
                $query->whereNull($columns['academic_year']);
            } else {
                $query->whereNotNull($columns['academic_year']);
            }
        }
        foreach ($columns as $field => $column) {
            if (isset($filters[$field])) {
                $query->where($column, $filters[$field]);
            }
        }

        return $query;
    }
}
