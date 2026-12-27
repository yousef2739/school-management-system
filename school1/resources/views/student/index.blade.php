@extends('layout.portal')
@section('title', 'Student dashboard')

@section('content')
    <header class="dashboard-banner">
        <div>
            <h1>{{ $student->fName }}’s academic overview</h1>
            <p>Your grades, progress, and enrollment history.</p>
        </div>
        <span class="period-label"><x-ui.icon name="calendar" :size="16" /> {{ $year?->name ?? 'Legacy calendar' }} · {{ $term?->termName ?? 'No active term' }}</span>
    </header>
    <div class="metric-grid">
        <x-ui.stat label="Overall average" :value="$average ?? '—'" :hint="$average !== null ? 'Out of 100, year-linked grades' : 'No year-linked grades'" icon="chart" />
        <x-ui.stat label="Current subjects" :value="$current->count()" icon="book" tone="teal" />
        <x-ui.stat label="Recorded terms" :value="$byTerm->count()" icon="calendar" tone="violet" />
        <x-ui.stat label="Enrollment records" :value="$enrollments->count() + $legacyEnrollments->count()" icon="history" tone="slate" />
    </div>
    <div class="dashboard-grid">
        <x-ui.panel title="Current results">
            <x-slot:actions><a href="{{ route('student.transcript') }}" class="btn btn-outline-primary btn-sm">View transcript</a></x-slot:actions>
            <x-ui.table label="Current results">
                <thead><tr><th scope="col">Subject</th><th scope="col">Grade</th></tr></thead>
                <tbody>
                    @forelse ($current as $row)
                        <tr><th scope="row">{{ $row['label'] }}</th><td>{{ $row['value'] ?? 'Missing' }}</td></tr>
                    @empty
                        <tr><td colspan="2">No assigned subjects for the active term.</td></tr>
                    @endforelse
                </tbody>
            </x-ui.table>
        </x-ui.panel>
        <x-ui.panel title="Personal performance trend" description="Average of recorded grades in each academic term.">
            <x-analytics.trend :points="$trend" :maximum="100" empty="No year-linked grades to chart." />
        </x-ui.panel>
    </div>
    <x-ui.panel title="Academic record">
        @forelse ($byTerm as $results)
            <h3 class="h6">{{ $results->first()->academic_year }} · {{ $results->first()->term_name }}</h3>
            <x-analytics.grade-records :records="$results" :label="$results->first()->academic_year.' · '.$results->first()->term_name.' grades'" />
        @empty
            <p class="empty-state">No year-linked grades recorded.</p>
        @endforelse
    </x-ui.panel>
    <x-ui.panel title="Enrollment history">
        <x-analytics.enrollments :records="$enrollments" />
    </x-ui.panel>
    @if ($legacy->isNotEmpty() || $legacyEnrollments->isNotEmpty())
        <x-ui.panel title="Legacy records without a verified academic year">
            @if ($legacy->isNotEmpty())<x-analytics.grade-records :records="$legacy" :legacy="true" label="Legacy grades" />@endif
            @if ($legacyEnrollments->isNotEmpty())<x-analytics.enrollments :records="$legacyEnrollments" />@endif
        </x-ui.panel>
    @endif
@endsection
@push('scripts')
    @vite('resources/js/dashboard.js')
@endpush
