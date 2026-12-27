<?php

namespace App\Support;

use App\Models\AcademicYear;
use App\Models\Term;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AcademicAnalytics
{
    public function context(): array
    {
        $yearId = AcademicCalendar::activeYearId();

        return [
            'yearId' => $yearId,
            'year' => $yearId === null ? null : AcademicYear::find($yearId),
            'term' => AcademicCalendar::termsFor($yearId)->where('active', 'yes')->whereDoesntHave('closure')->first(),
        ];
    }

    public function roster(?int $yearId): Builder
    {
        $students = DB::table('users as student')->where('student.role', 'student');
        if ($yearId === null) {
            return $students->whereNotNull('student.classeID')->select('student.userID', 'student.classeID');
        }

        return $students->join('student_enrollments as enrollment', 'enrollment.userID', '=', 'student.userID')
            ->where('enrollment.academicYearID', $yearId)->where('enrollment.is_current', true)
            ->select('student.userID', 'enrollment.classeID');
    }

    public function pairs(?int $yearId, ?int $teacherId = null): Builder
    {
        $table = $yearId === null ? 'subject_teacher_classes' : 'teacher_year_assignments';

        return TeacherAssignments::forYear($yearId)
            ->join('users as teacher', 'teacher.userID', '=', $table.'.userID')->where('teacher.role', 'teacher')
            ->when($teacherId !== null, fn (Builder $query) => $query->where('teacher.userID', $teacherId))
            ->join('classes as room', 'room.classeID', '=', $table.'.classeID')
            ->whereExists(fn (Builder $curriculum) => $curriculum->selectRaw('1')->from('subject_certificate_departments as curriculum')
                ->whereColumn('curriculum.certificateDepartmentID', 'room.certificateDepartmentID')
                ->whereColumn('curriculum.subjectID', $table.'.subjectID'))
            ->select($table.'.classeID', $table.'.subjectID')->distinct();
    }

    public function grades(): Builder
    {
        return DB::table('grade_user_classe_subject_terms as link')->where('link.role', 'student')
            ->join('grades as result', 'result.gradeID', '=', 'link.gradeID')
            ->join('classes as room', 'room.classeID', '=', 'link.classeID')
            ->join('subjects as subject', 'subject.subjectID', '=', 'link.subjectID')
            ->join('terms as term', 'term.termID', '=', 'link.termID')
            ->leftJoin('academic_year_terms as calendar_term', 'calendar_term.termID', '=', 'link.termID')
            ->leftJoin('grade_enrollments as provenance', 'provenance.gradeID', '=', 'link.gradeID')
            ->leftJoin('student_enrollments as enrollment', function ($join) {
                $join->on('enrollment.enrollmentID', '=', 'provenance.enrollmentID')
                    ->on('enrollment.userID', '=', 'link.userID')->on('enrollment.classeID', '=', 'link.classeID')
                    ->on('enrollment.academicYearID', '=', 'calendar_term.academicYearID');
            })->leftJoin('academic_years as year', 'year.academicYearID', '=', 'enrollment.academicYearID');
    }

    public function progress(?int $yearId, ?Term $term, ?int $teacherId = null): Builder
    {
        $query = DB::query()->fromSub($this->pairs($yearId, $teacherId), 'pair')
            ->join('classes as room', 'room.classeID', '=', 'pair.classeID')
            ->join('subjects as subject', 'subject.subjectID', '=', 'pair.subjectID')
            ->leftJoinSub($this->roster($yearId), 'roster', 'roster.classeID', '=', 'pair.classeID');
        $query->groupBy('pair.classeID', 'pair.subjectID', 'room.roomNbr', 'subject.subjectName')
            ->select('pair.classeID as class_id', 'pair.subjectID as subject_id', 'room.roomNbr as class_name', 'subject.subjectName as subject_name')
            ->selectRaw('COUNT(roster.userID) as enrolled');
        if ($term === null) {
            return $query->selectRaw('NULL as submitted, NULL as missing, NULL as average');
        }

        $recorded = $this->grades()->where('link.termID', $term->getKey());
        if ($yearId !== null) {
            $recorded->where('year.academicYearID', $yearId);
        } else {
            $recorded->whereNull('year.academicYearID');
        }
        $recorded->select('link.userID', 'link.classeID', 'link.subjectID', 'result.grade');

        return $query->leftJoinSub($recorded, 'recorded', function ($join) {
            $join->on('recorded.userID', '=', 'roster.userID')->on('recorded.classeID', '=', 'pair.classeID')
                ->on('recorded.subjectID', '=', 'pair.subjectID');
        })->selectRaw('COUNT(recorded.grade) as submitted, COUNT(roster.userID) - COUNT(recorded.grade) as missing, AVG(recorded.grade) as average');
    }

    public function capacity(?int $yearId): Paginator
    {
        $totals = DB::query()->fromSub($this->roster($yearId), 'roster')->groupBy('classeID')
            ->select('classeID')->selectRaw('COUNT(*) as enrolled');

        return DB::table('classes as room')->leftJoinSub($totals, 'total', 'room.classeID', '=', 'total.classeID')
            ->orderBy('room.roomNbr')->orderBy('room.classeID')
            ->simplePaginate(20, ['room.classeID', 'room.roomNbr', 'room.maxNbrStud', DB::raw('COALESCE(total.enrolled, 0) as enrolled')], 'class_page')
            ->withQueryString();
    }

    public function enrollmentTrend(): Collection
    {
        return DB::table('student_enrollments')->whereNotNull('academicYearID')->whereNotNull('started_at')
            ->where('source', 'recorded')->selectRaw('SUBSTR(started_at, 1, 7) as month, COUNT(DISTINCT userID) as students')
            ->groupByRaw('SUBSTR(started_at, 1, 7)')->orderByDesc('month')->limit(12)->get()->reverse()->values();
    }

    public function performance(Builder $grades): Builder
    {
        return $grades->groupBy('year.academicYearID', 'year.name', 'room.classeID', 'room.roomNbr',
            'subject.subjectID', 'subject.subjectName', 'term.termID', 'term.termName', 'calendar_term.starts_on')
            ->select('year.name as academic_year', 'room.roomNbr as class_name', 'subject.subjectName as subject_name', 'term.termName as term_name')
            ->selectRaw('COUNT(result.grade) as submitted, AVG(result.grade) as average')
            ->orderBy('calendar_term.starts_on')->orderBy('term.termID')->orderBy('room.roomNbr')->orderBy('room.classeID')
            ->orderBy('subject.subjectName')->orderBy('subject.subjectID');
    }
}
