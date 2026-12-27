<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @vite('resources/css/bootstrap.css')
    <style>
        @media print {
            .report-controls { display: none !important; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <main class="container py-4">
        <h1>{{ $title }}</h1>
        @if ($subtitle)
            <p>{{ $subtitle }}</p>
        @endif
        @if ($hasPeriod)
            <p>{{ ($filters['period'] ?? null) === 'legacy' ? 'Legacy records with no verified academic-year context' : 'Records linked to an academic year' }}</p>
        @endif
        @php($selection = array_diff_key($filters, ['format' => true]))
        <nav class="report-controls d-flex flex-wrap gap-3 mb-3" aria-label="Report actions">
            <a href="{{ $back }}">Back</a>
            @if ($print)
                <a href="{{ $action.'?'.http_build_query($selection) }}">Report filters</a>
                <span>Use your browser’s print command to print or save as PDF.</span>
            @else
                <a href="{{ $action.'?'.http_build_query(['format' => 'print'] + $selection) }}">Print view</a>
                <a href="{{ $action.'?'.http_build_query(['format' => 'csv'] + $selection) }}">Download CSV</a>
            @endif
        </nav>
        @if (! $print && ($options || $hasPeriod))
            <form method="GET" action="{{ $action }}" class="row g-3 mb-4 align-items-end report-controls">
                @if ($hasPeriod)
                    <div class="col-md-auto">
                        <label for="report-period" class="form-label">Record scope</label>
                        <select id="report-period" name="period" class="form-select">
                            <option value="recorded" @selected(($filters['period'] ?? 'recorded') === 'recorded')>Academic years</option>
                            <option value="legacy" @selected(($filters['period'] ?? null) === 'legacy')>Legacy records</option>
                        </select>
                    </div>
                @endif
                @foreach ($options as $key => [$label, $values])
                    <div class="col-md-auto">
                        <label for="report-{{ $key }}" class="form-label">{{ $label }}</label>
                        <select id="report-{{ $key }}" name="{{ $key }}" class="form-select">
                            <option value="">All</option>
                            @foreach ($values as $id => $value)
                                <option value="{{ $id }}" @selected(($filters[$key] ?? null) == $id)>{{ $value }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <div class="col-md-auto"><button class="btn btn-primary" type="submit">Apply filters</button></div>
            </form>
        @endif
        @if ($errors->any())
            <ul class="alert alert-danger" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        @if ($truncated)
            <p>Print view shows the first 500 rows. Narrow the filters or download the full CSV.</p>
        @endif
        <div class="table-responsive"><table class="table table-striped">
            <thead><tr>@foreach ($columns as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        @foreach ($columns as $key => $label)
                            <td>{{ $key === 'average' && $row->$key !== null ? round($row->$key, 1) : ($row->$key ?? '—') }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) }}">No records match these filters.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        @unless ($print)
            <div class="report-controls">{{ $rows->links() }}</div>
        @endunless
    </main>
</body>
</html>
