@extends('admin.layoutAdmin.layout')
@section('content')
    <main class="main-panel">
        <div class="content"><div class="container-fluid">
            <h1 class="page-title">Dashboard</h1>
            <p>{{ $year?->name ?? 'No active academic year' }} · {{ $term?->termName ?? 'No active term' }}</p>
            @if ($yearId === null && $term)
                <p>Current roster and term progress use the legacy calendar.</p>
            @endif
            <div class="row">
                @foreach ($cards as $label => $total)
                    <div class="col-sm-6 col-xl-3">
                        <div class="card card-stats card-primary"><div class="card-body">
                            <p class="card-category">{{ $label }}</p>
                            <p class="card-title mb-0">{{ $total }}</p>
                        </div></div>
                    </div>
                @endforeach
            </div>
            <section class="card" aria-labelledby="capacity-title"><div class="card-body">
                <h2 class="h5" id="capacity-title">Enrollment and class capacity</h2>
                <div class="table-responsive"><table class="table table-striped">
                    <thead><tr><th>Class</th><th>Enrolled</th><th>Capacity</th><th>Occupancy</th></tr></thead>
                    <tbody>
                        @forelse ($capacity as $row)
                            <tr>
                                <td>{{ $row->roomNbr }}</td><td>{{ $row->enrolled }}</td><td>{{ $row->maxNbrStud }}</td>
                                <td>
                                    @if ($row->maxNbrStud > 0)
                                        <meter min="0" max="{{ $row->maxNbrStud }}" value="{{ min($row->enrolled, $row->maxNbrStud) }}" aria-label="Seats used"></meter>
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
                </table></div>
                {{ $capacity->links() }}
                <a href="{{ route('reports.school', 'enrollment') }}">Enrollment report</a>
            </div></section>

            <section class="card" aria-labelledby="enrollment-trend"><div class="card-body">
                <h2 class="h5" id="enrollment-trend">Enrollment trends</h2>
                <p>Distinct students with a recorded enrollment start in each month.</p>
                <x-analytics.trend :points="$trend->map(fn ($row) => ['label' => $row->month, 'value' => (int) $row->students])"
                    empty="No dated enrollment starts." />
            </div></section>

            <section class="card" aria-labelledby="progress-title"><div class="card-body">
                <h2 class="h5" id="progress-title">Grade submission progress</h2>
                @if ($term)
                    <p>{{ $submitted }} submitted · {{ $missing }} missing</p>
                @else
                    <p>Submission progress is available when a term is active.</p>
                @endif
                <x-analytics.progress :assignments="$progress" />
                {{ $progress->links() }}
            </div></section>

            <section class="card" aria-labelledby="performance-title"><div class="card-body">
                <h2 class="h5" id="performance-title">Academic performance in the active year</h2>
                <div class="table-responsive"><table class="table table-striped">
                    <thead><tr><th>Term</th><th>Class</th><th>Subject</th><th>Recorded grades</th><th>Average</th></tr></thead>
                    <tbody>
                        @forelse ($performance as $row)
                            <tr><td>{{ $row->term_name }}</td><td>{{ $row->class_name }}</td><td>{{ $row->subject_name }}</td><td>{{ $row->submitted }}</td><td>{{ round($row->average, 1) }}</td></tr>
                        @empty
                            <tr><td colspan="5">No year-linked grades for the active year.</td></tr>
                        @endforelse
                    </tbody>
                </table></div>
                <a href="{{ route('reports.school', 'performance') }}">Class performance report</a>
            </div></section>
        </div></div>
    </main>
@endsection
@push('scripts')
    @vite('resources/js/dashboard.js')
@endpush
