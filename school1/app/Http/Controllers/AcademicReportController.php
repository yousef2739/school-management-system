<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AcademicAnalytics;
use App\Support\AcademicReports;
use App\Support\ReportOutput;
use App\Support\SchoolAccounts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicReportController extends Controller
{
    public function __construct(private AcademicReports $reports, private ReportOutput $output) {}

    public function index()
    {
        return response()->view('reports.index', ['reports' => AcademicReports::TYPES], 200, ReportOutput::HEADERS);
    }

    public function school(Request $request, string $report)
    {
        return $this->render($request, $report, route('reports.school', $report), route('reports.index'));
    }

    public function student(Request $request)
    {
        return $this->render($request, 'transcript', route('student.transcript'), route('student.portal'), $request->user());
    }

    public function transcript(Request $request, User $student)
    {
        abort_unless(SchoolAccounts::records('student')->whereKey($student->getKey())->exists(), 404);

        return $this->render($request, 'transcript', route('reports.transcript', $student), route('students.show', $student), $student);
    }

    public function teacher(Request $request, AcademicAnalytics $analytics)
    {
        $filters = $request->validate(['format' => ['nullable', 'in:html,print,csv']]);
        $context = $analytics->context();
        $query = $analytics->progress($context['yearId'], $context['term'], $request->user()->getKey())
            ->orderBy('class_name')->orderBy('class_id')->orderBy('subject_name')->orderBy('subject_id');

        return $this->output->show($query, [
            'class_name' => 'Class', 'subject_name' => 'Subject', 'enrolled' => 'Enrolled',
            'submitted' => 'Submitted', 'missing' => 'Missing', 'average' => 'Average',
        ], [
            'title' => 'My teaching progress', 'filename' => 'teaching-progress', 'action' => route('teacher.report'),
            'back' => route('teacher'), 'filters' => $filters, 'options' => [], 'hasPeriod' => false,
            'subtitle' => ($context['year']?->name ?? 'Legacy calendar').' · '.($context['term']?->termName ?? 'No active term'),
        ]);
    }

    private function render(Request $request, string $report, string $action, string $back, ?User $student = null)
    {
        $rules = array_fill_keys(AcademicReports::FILTERS[$report], ['nullable', 'integer', 'min:1']);
        $filters = $this->reports->filters($report, $request->validate($rules + [
            'period' => ['nullable', 'in:recorded,legacy'], 'format' => ['nullable', 'in:html,print,csv'],
        ]));
        if (($filters['period'] ?? null) === 'legacy' && isset($filters['academic_year'])) {
            throw ValidationException::withMessages(['academic_year' => 'Clear the academic-year filter to view legacy records.']);
        }
        [$query, $columns] = $this->reports->report($report, $filters, $student?->getKey());
        $format = $filters['format'] ?? 'html';
        $options = $format === 'html' ? $this->options($report, $filters, $request->user()->role === 'student' ? $student : null) : [];

        return $this->output->show($query, $columns, [
            'title' => $student ? 'Student transcript' : AcademicReports::TYPES[$report],
            'subtitle' => $student ? $student->fName.' '.$student->lName.' · Student ID '.$student->getKey() : null,
            'filename' => $report, 'options' => $options, 'hasPeriod' => true,
            'filters' => $filters, 'action' => $action, 'back' => $back,
        ]);
    }

    private function options(string $report, array $filters, ?User $student): array
    {
        $fields = [
            'academic_year' => ['Academic year', 'academic_years', 'academicYearID', 'name', 'academic_year'],
            'term' => ['Term', 'terms', 'termID', 'termName', 'term_name'],
            'class' => ['Class', 'classes', 'classeID', 'roomNbr', 'class_name'],
            'subject' => ['Subject', 'subjects', 'subjectID', 'subjectName', 'subject_name'],
        ];
        $ownRecords = $student ? $this->reports->transcript($student->getKey(), ['period' => $filters['period'] ?? 'recorded'])->get() : null;
        $options = [];
        foreach (AcademicReports::FILTERS[$report] as $key) {
            [$label, $table, $id, $name, $alias] = $fields[$key];
            if ($key === 'term') {
                $terms = $ownRecords ?? DB::table('terms')->leftJoin('academic_year_terms as calendar', 'calendar.termID', '=', 'terms.termID')
                    ->leftJoin('academic_years as year', 'year.academicYearID', '=', 'calendar.academicYearID')
                    ->get(['terms.termID', 'terms.termName as term_name', 'year.name as academic_year']);
                $choices = $terms->mapWithKeys(fn ($term) => [
                    $term->termID => $term->term_name.' · '.($term->academic_year ?? 'Legacy'),
                ])->sort();
            } else {
                $choices = $ownRecords === null ? DB::table($table)->orderBy($name)->pluck($name, $id)
                    : $ownRecords->whereNotNull($id)->pluck($alias, $id)->sort();
            }
            $options[$key] = [$label, $choices];
        }

        return $options;
    }
}
