@props(['records'])
<x-ui.table label="Enrollment records" :wide="true">
    <thead><tr><th scope="col">Academic year</th><th scope="col">Class</th><th scope="col">Started</th><th scope="col">Ended</th><th scope="col">Status</th></tr></thead>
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
</x-ui.table>
