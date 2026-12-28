@props(['records', 'legacy' => false, 'label' => 'Academic grades'])
<x-ui.table :label="$label">
    <thead><tr>@if ($legacy)<th scope="col">Recorded term</th>@endif<th scope="col">Subject</th><th scope="col">Class</th><th scope="col">Grade</th></tr></thead>
    <tbody>
        @foreach ($records as $record)
            <tr>@if ($legacy)<td>{{ $record->term_name }}</td>@endif<td>{{ $record->subject_name }}</td><td>{{ $record->class_name }}</td><td>{{ $record->grade }}</td></tr>
        @endforeach
    </tbody>
</x-ui.table>
