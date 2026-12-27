<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student dashboard</title>
    @vite(['resources/css/bootstrap.css', 'resources/js/dashboard.js'])
</head>
<body>
    <main class="container py-4">
        <form action="{{ route('logout') }}" method="POST" class="text-end">
            @csrf
            <button type="submit" class="btn btn-outline-secondary">Logout</button>
        </form>
        <h1>{{ $student->fName }}</h1>
        <p><a href="{{ route('student.transcript') }}">My transcript</a></p>
        <section aria-labelledby="current-results">
            <h2 class="h5" id="current-results">Current results</h2>
            <p>{{ $year?->name ?? 'Legacy calendar' }} · {{ $term?->termName ?? 'No active term' }}</p>
            <table class="table table-striped">
                <thead><tr><th>Subject</th><th>Grade</th></tr></thead>
                <tbody>
                    @forelse ($current as $row)
                        <tr><td>{{ $row['label'] }}</td><td>{{ $row['value'] ?? 'Missing' }}</td></tr>
                    @empty
                        <tr><td colspan="2">No assigned subjects for the active term.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        <section class="mb-4" aria-labelledby="student-trend">
            <h2 class="h5" id="student-trend">Personal performance trend</h2>
            @if ($average !== null)
                <p>Average across recorded year-linked grades {{ $average }} out of 100.</p>
            @endif
            <x-analytics.trend :points="$trend" :maximum="100" empty="No year-linked grades to chart." />
        </section>
        <section class="mb-4" aria-labelledby="academic-record">
            <h2 class="h5" id="academic-record">Academic record</h2>
            @forelse ($byTerm as $results)
                <h3 class="h6">{{ $results->first()->academic_year }} · {{ $results->first()->term_name }}</h3>
                <x-analytics.grade-records :records="$results" />
            @empty
                <p>No year-linked grades recorded.</p>
            @endforelse
        </section>
        <section class="mb-4" aria-labelledby="enrollment-record">
            <h2 class="h5" id="enrollment-record">Enrollment history</h2>
            <x-analytics.enrollments :records="$enrollments" />
        </section>
        @if ($legacy->isNotEmpty() || $legacyEnrollments->isNotEmpty())
            <section aria-labelledby="legacy-records">
                <h2 class="h5" id="legacy-records">Legacy records without a verified academic year</h2>
                @if ($legacy->isNotEmpty())
                    <x-analytics.grade-records :records="$legacy" :legacy="true" />
                @endif
                @if ($legacyEnrollments->isNotEmpty())
                    <x-analytics.enrollments :records="$legacyEnrollments" />
                @endif
            </section>
        @endif
    </main>
</body>
</html>
