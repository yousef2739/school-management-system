<?php

namespace App\Http\Controllers;

use App\Support\AcademicAnalytics;
use App\Support\ReportOutput;
use Illuminate\Support\Facades\DB;

class AnalyticsDashboardController extends Controller
{
    public function __invoke(AcademicAnalytics $analytics)
    {
        $context = $analytics->context();
        $yearId = $context['yearId'];
        $term = $context['term'];
        $accounts = DB::table('users')->whereIn('role', ['student', 'teacher'])->groupBy('role')
            ->selectRaw('role, COUNT(*) as total')->pluck('total', 'role');
        $occupied = DB::query()->fromSub($analytics->roster($yearId), 'roster')->select('classeID');
        $assigned = DB::query()->fromSub($analytics->pairs($yearId), 'pair')->select('classeID');
        $activeClasses = $occupied->union($assigned);
        $activeSubjects = DB::table('subject_certificate_departments as curriculum')
            ->join('classes as room', 'room.certificateDepartmentID', '=', 'curriculum.certificateDepartmentID')
            ->joinSub(clone $activeClasses, 'active_class', 'active_class.classeID', '=', 'room.classeID')
            ->distinct()->count('curriculum.subjectID');
        $progress = $analytics->progress($yearId, $term);
        $totals = $term ? DB::query()->fromSub(clone $progress, 'progress')
            ->selectRaw('COALESCE(SUM(submitted), 0) as submitted, COALESCE(SUM(missing), 0) as missing')->first() : null;
        $performance = $yearId === null ? collect() : $analytics->performance(
            $analytics->grades()->where('year.academicYearID', $yearId),
        )->limit(20)->get();

        return response()->view('admin.dachboard', $context + [
            'cards' => ['Active students' => $accounts['student'] ?? 0, 'Active teachers' => $accounts['teacher'] ?? 0,
                'Active classes' => DB::query()->fromSub($activeClasses, 'active_class')->count(), 'Active subjects' => $activeSubjects],
            'capacity' => $analytics->capacity($yearId),
            'progress' => $progress->orderBy('class_name')->orderBy('class_id')->orderBy('subject_name')->orderBy('subject_id')
                ->simplePaginate(20, ['*'], 'progress_page')->withQueryString(),
            'submitted' => $totals?->submitted,
            'missing' => $totals?->missing,
            'trend' => $analytics->enrollmentTrend(),
            'performance' => $performance,
        ], 200, ReportOutput::HEADERS);
    }
}
