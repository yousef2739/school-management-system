@extends($print ? 'layout.report-print' : 'layout.portal')
@section('title', $title)

@section('content')
    @php($selection = array_diff_key($filters, ['format' => true]))
    <x-ui.page :title="$title" :subtitle="$subtitle">
        <x-slot:actions>
            <nav class="report-controls page-actions" aria-label="Report actions">
                <a class="btn btn-outline-secondary btn-sm" href="{{ $back }}">Back</a>
                @if ($print)
                    <a class="btn btn-outline-primary btn-sm" href="{{ $action.'?'.http_build_query($selection) }}">Report filters</a>
                @else
                    <a class="btn btn-outline-secondary btn-sm" href="{{ $action.'?'.http_build_query(['format' => 'print'] + $selection) }}">Print view</a>
                    <a class="btn btn-primary btn-sm" href="{{ $action.'?'.http_build_query(['format' => 'csv'] + $selection) }}">Download CSV</a>
                @endif
            </nav>
        </x-slot:actions>
    </x-ui.page>
    @if ($hasPeriod)
        <p class="period-label">{{ ($filters['period'] ?? null) === 'legacy' ? 'Legacy records with no verified academic-year context' : 'Records linked to an academic year' }}</p>
    @endif
    @if ($print)<p class="notice notice-info report-controls">Use your browser’s print command to print or save as PDF.</p>@endif
    @if (! $print && ($options || $hasPeriod))
        <form method="GET" action="{{ $action }}" class="filter-bar report-controls">
            @if ($hasPeriod)
                <div class="filter-field">
                    <label for="report-period" class="form-label">Record scope</label>
                    <select id="report-period" name="period" class="form-select">
                        <option value="recorded" @selected(($filters['period'] ?? 'recorded') === 'recorded')>Academic years</option>
                        <option value="legacy" @selected(($filters['period'] ?? null) === 'legacy')>Legacy records</option>
                    </select>
                </div>
            @endif
            @foreach ($options as $key => [$label, $values])
                <div class="filter-field">
                    <label for="report-{{ $key }}" class="form-label">{{ $label }}</label>
                    <select id="report-{{ $key }}" name="{{ $key }}" class="form-select">
                        <option value="">All</option>
                        @foreach ($values as $id => $value)
                            <option value="{{ $id }}" @selected(($filters[$key] ?? null) == $id)>{{ $value }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
            <div class="page-actions">
                <button class="btn btn-primary" type="submit">Apply filters</button>
                @if ($selection)<a class="btn btn-outline-secondary" href="{{ $action }}">Clear</a>@endif
            </div>
        </form>
    @endif
    @if ($truncated)
        <p class="notice notice-info" role="status">Print view shows the first 500 rows. Narrow the filters or download the full CSV.</p>
    @endif
    <x-ui.table :label="$title" :wide="count($columns) > 4">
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
    </x-ui.table>
    @unless ($print)
        <div class="report-controls">{{ $rows->links() }}</div>
    @endunless
@endsection
