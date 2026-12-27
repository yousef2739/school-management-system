@props(['assignments', 'teacher' => false])
<div class="table-responsive"><table class="table table-striped">
    <thead><tr><th>Class</th><th>Subject</th><th>Enrolled</th><th>Submitted</th><th>Missing</th><th>Average</th></tr></thead>
    <tbody>
        @forelse ($assignments as $row)
            <tr>
                <td>
                    @if ($teacher)
                        <a href="{{ route('teacher.classe', [$row->class_id, $row->subject_id]) }}">{{ $row->class_name }}</a>
                    @else
                        {{ $row->class_name }}
                    @endif
                </td>
                <td>{{ $row->subject_name }}</td><td>{{ $row->enrolled }}</td><td>{{ $row->submitted ?? '—' }}</td>
                <td>{{ $row->missing ?? '—' }}</td><td>{{ $row->average === null ? '—' : round($row->average, 1) }}</td>
            </tr>
        @empty
            <tr><td colspan="6">{{ $teacher ? 'No teaching assignments.' : 'No eligible teaching assignments.' }}</td></tr>
        @endforelse
    </tbody>
</table></div>
