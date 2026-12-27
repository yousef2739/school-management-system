<?php

namespace App\Http\Controllers;

use App\Support\AcademicAnalytics;
use App\Support\AcademicReports;
use App\Support\ReportOutput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentPageController extends Controller
{
    public function index(Request $request, AcademicAnalytics $analytics, AcademicReports $reports)
    {
        $student = $request->user();
        $context = $analytics->context();
        $yearId = $context['yearId'];
        $term = $context['term'];
        $studentId = $student->getKey();
        $grades = $reports->transcript($studentId, [])->get();
        $legacy = $reports->transcript($studentId, ['period' => 'legacy'])->get();
        $byTerm = $grades->groupBy('termID');
        $trend = $byTerm->map(fn ($records) => [
            'label' => $records->first()->academic_year.' · '.$records->first()->term_name,
            'value' => round($records->avg('grade'), 1),
        ]);
        [$enrollmentQuery] = $reports->enrollments([], $studentId);
        [$legacyEnrollments] = $reports->enrollments(['period' => 'legacy'], $studentId);
        $currentClass = $analytics->roster($yearId)->where('student.userID', $studentId)->first()?->classeID;
        $current = collect();
        if ($term && $currentClass) {
            $recorded = ($yearId === null ? $legacy : $grades)->where('termID', $term->getKey())
                ->where('classeID', $currentClass)->keyBy('subjectID');
            $pairs = $analytics->pairs($yearId)->where('room.classeID', $currentClass);
            $current = DB::query()->fromSub($pairs, 'pair')
                ->join('subjects as subject', 'subject.subjectID', '=', 'pair.subjectID')
                ->orderBy('subject.subjectName')->get(['pair.subjectID', 'subject.subjectName'])
                ->map(fn ($subject) => ['label' => $subject->subjectName, 'value' => $recorded->get($subject->subjectID)?->grade]);
        }

        return response()->view('student.index', $context + [
            'student' => $student,
            'current' => $current,
            'average' => $grades->isEmpty() ? null : round($grades->avg('grade'), 1),
            'byTerm' => $byTerm,
            'legacy' => $legacy,
            'enrollments' => $enrollmentQuery->get(),
            'legacyEnrollments' => $legacyEnrollments->get(),
            'trend' => $trend,
        ], 200, ReportOutput::HEADERS);
    }
}
