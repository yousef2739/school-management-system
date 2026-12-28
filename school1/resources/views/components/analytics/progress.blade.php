@props(['assignments', 'teacher' => false])
<x-ui.table label="Grade submission progress by class and subject" :wide="true">
    <thead><tr><th scope="col">Class</th><th scope="col">Subject</th><th scope="col">Enrolled</th><th scope="col">Submitted</th><th scope="col">Missing</th><th scope="col">Average</th></tr></thead>
    <tbody>
        @forelse ($assignments as $row)
            <tr>
                <th scope="row">
                    @if ($teacher)
                        <a href="{{ route('teacher.classe', [$row->class_id, $row->subject_id]) }}">{{ $row->class_name }}</a>
                    @else
                        {{ $row->class_name }}
                    @endif
                </th>
                <td>{{ $row->subject_name }}</td><td class="num">{{ $row->enrolled }}</td><td class="num">{{ $row->submitted ?? '—' }}</td>
                <td class="num">{{ $row->missing ?? '—' }}</td><td class="num">{{ $row->average === null ? '—' : round($row->average, 1) }}</td>
            </tr>
        @empty
            <tr><td colspan="6">{{ $teacher ? 'No teaching assignments.' : 'No eligible teaching assignments.' }}</td></tr>
        @endforelse
    </tbody>
</x-ui.table>
