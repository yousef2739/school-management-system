@props(['records', 'legacy' => false])
<table class="table table-striped">
    <thead><tr>@if ($legacy)<th>Recorded term</th>@endif<th>Subject</th><th>Class</th><th>Grade</th></tr></thead>
    <tbody>
        @foreach ($records as $record)
            <tr>@if ($legacy)<td>{{ $record->term_name }}</td>@endif<td>{{ $record->subject_name }}</td><td>{{ $record->class_name }}</td><td>{{ $record->grade }}</td></tr>
        @endforeach
    </tbody>
</table>
