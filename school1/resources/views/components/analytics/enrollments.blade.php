@props(['records'])
<table class="table table-striped">
    <thead><tr><th>Academic year</th><th>Class</th><th>Started</th><th>Ended</th><th>Status</th></tr></thead>
    <tbody>
        @forelse ($records as $record)
            <tr>
                <td>{{ $record->academic_year ?? 'Year unknown' }}</td><td>{{ $record->class_name }}</td>
                <td>{{ $record->started_at ?? 'Unknown' }}</td><td>{{ $record->ended_at ?? '—' }}</td><td>{{ $record->status }}</td>
            </tr>
        @empty
            <tr><td colspan="5">No year-linked enrollments.</td></tr>
        @endforelse
    </tbody>
</table>
