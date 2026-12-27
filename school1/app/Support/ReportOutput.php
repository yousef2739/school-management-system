<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Response;

class ReportOutput
{
    public const HEADERS = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Referrer-Policy' => 'no-referrer'];

    public function show(Builder $query, array $columns, array $page)
    {
        $format = $page['filters']['format'] ?? 'html';
        if ($format === 'csv') {
            return Response::streamDownload(function () use ($query, $columns) {
                $output = fopen('php://output', 'wb');
                try {
                    fputcsv($output, array_values($columns), ',', '"', '');
                    foreach ($query->lazy(500) as $row) {
                        fputcsv($output, array_map(fn (string $column) => $this->csvCell($row->$column), array_keys($columns)), ',', '"', '');
                    }
                } finally {
                    fclose($output);
                }
            }, $page['filename'].'.csv', self::HEADERS + ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $print = $format === 'print';
        $rows = $print ? $query->limit(501)->get() : $query->simplePaginate(25)->withQueryString();

        return response()->view('reports.table', $page + [
            'columns' => $columns, 'print' => $print, 'truncated' => $print && $rows->count() > 500,
            'rows' => $print ? $rows->take(500) : $rows,
        ], 200, self::HEADERS);
    }

    private function csvCell(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/^(?:[\p{Z}\p{Cc}\p{Cf}]*[=+@\-＝＋＠－]|[\t\r\n])/u', $value)) {
            // A visible prefix survives spreadsheet save-and-reopen cycles that remove escape characters.
            return '[text] '.$value;
        }

        return $value;
    }
}
