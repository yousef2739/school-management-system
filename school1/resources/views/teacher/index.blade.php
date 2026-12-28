@extends('layout.portal')
@section('title', 'Teacher dashboard')

@section('content')
    <header class="dashboard-banner">
        <div>
            <h1>Teaching overview</h1>
            <p>Review your classes and follow up on missing grades.</p>
        </div>
        <span class="period-label"><x-ui.icon name="calendar" :size="16" /> {{ $year?->name ?? 'Legacy calendar' }} · {{ $term?->termName ?? 'No active term' }}</span>
    </header>
    <div class="metric-grid">
        <x-ui.stat label="Assigned classes" :value="$assignments->unique('class_id')->count()" icon="room" />
        <x-ui.stat label="Enrolled students" :value="$assignments->unique('class_id')->sum('enrolled')" icon="users" tone="teal" />
        <x-ui.stat label="Submitted grades" :value="$term ? $assignments->sum('submitted') : '—'" icon="check" tone="violet" />
        <x-ui.stat label="Missing grades" :value="$term ? $assignments->sum('missing') : '—'" icon="file" tone="slate" />
    </div>
    <x-ui.panel title="My classes and subjects" description="Open a class to review its roster and submit grades.">
        <x-slot:actions><a href="{{ route('teacher.report') }}" class="btn btn-outline-primary btn-sm">Teaching progress report</a></x-slot:actions>
        @if (! $term)<p class="notice notice-info">Submission totals are available when a term is active.</p>@endif
        <x-analytics.progress :assignments="$assignments" :teacher="true" />
    </x-ui.panel>
@endsection
