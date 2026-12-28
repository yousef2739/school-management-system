@extends('layout.portal')
@section('title', 'Dashboard')

@section('content')
    <header class="dashboard-banner">
        <div>
            <h1>School overview</h1>
            <p>Enrollment, teaching activity, and academic performance.</p>
        </div>
        <span class="period-label"><x-ui.icon name="calendar" :size="16" /> {{ $year?->name ?? 'No active academic year' }} · {{ $term?->termName ?? 'No active term' }}</span>
    </header>
    @if ($yearId === null && $term)
        <p class="notice notice-info">Current roster and term progress use the legacy calendar.</p>
    @endif

    <div class="metric-grid">
        @foreach (array_keys($cards) as $index => $label)
            <x-ui.stat :label="$label" :value="$cards[$label]" :icon="['school', 'users', 'room', 'book'][$index]" :tone="['blue', 'teal', 'violet', 'slate'][$index]" />
        @endforeach
    </div>

    <div class="dashboard-grid">
        <x-ui.panel title="Enrollment trends" description="Distinct students who started an enrollment each month.">
            <x-slot:actions><a class="btn btn-outline-primary btn-sm" href="{{ route('reports.school', 'enrollment') }}">Enrollment report</a></x-slot:actions>
            <x-analytics.trend :points="$trend->map(fn ($row) => ['label' => $row->month, 'value' => (int) $row->students])"
                empty="No dated enrollment starts." />
        </x-ui.panel>

        <x-ui.panel title="Class capacity" description="Current enrollment and available seats.">
            <x-ui.table label="Class capacity">
                <thead><tr><th scope="col">Class</th><th scope="col">Enrolled</th><th scope="col">Capacity</th><th scope="col">Occupancy</th></tr></thead>
                <tbody>
                    @forelse ($capacity as $row)
                        <tr>
                            <th scope="row">{{ $row->roomNbr }}</th><td class="num">{{ $row->enrolled }}</td><td class="num">{{ $row->maxNbrStud }}</td>
                            <td class="capacity-cell">
                                @if ($row->maxNbrStud > 0)
                                    <meter class="occupancy-meter" min="0" max="{{ $row->maxNbrStud }}" value="{{ min($row->enrolled, $row->maxNbrStud) }}" aria-label="{{ $row->roomNbr }} seats used"></meter>
                                    {{ round(100 * $row->enrolled / $row->maxNbrStud, 1) }}%
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No classes recorded.</td></tr>
                    @endforelse
                </tbody>
            </x-ui.table>
            {{ $capacity->links() }}
        </x-ui.panel>
    </div>

    <x-ui.panel title="Grade submission progress">
        @if ($term)
            <p class="period-label">{{ $submitted }} submitted · {{ $missing }} missing</p>
        @else
            <p class="empty-state">Submission progress is available when a term is active.</p>
        @endif
        <x-analytics.progress :assignments="$progress" />
        {{ $progress->links() }}
    </x-ui.panel>

    <x-ui.panel title="Academic performance in the active year">
        <x-slot:actions><a class="btn btn-outline-primary btn-sm" href="{{ route('reports.school', 'performance') }}">Class performance report</a></x-slot:actions>
        <x-ui.table label="Academic performance" :wide="true">
            <thead><tr><th scope="col">Term</th><th scope="col">Class</th><th scope="col">Subject</th><th scope="col">Recorded grades</th><th scope="col">Average</th></tr></thead>
            <tbody>
                @forelse ($performance as $row)
                    <tr><td>{{ $row->term_name }}</td><td>{{ $row->class_name }}</td><th scope="row">{{ $row->subject_name }}</th><td>{{ $row->submitted }}</td><td>{{ round($row->average, 1) }}</td></tr>
                @empty
                    <tr><td colspan="5">No year-linked grades for the active year.</td></tr>
                @endforelse
            </tbody>
        </x-ui.table>
    </x-ui.panel>
@endsection
@push('scripts')
    @vite('resources/js/dashboard.js')
@endpush
