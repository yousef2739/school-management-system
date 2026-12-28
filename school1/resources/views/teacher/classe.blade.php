@extends('layout.portal')
@section('title', 'Class roster')

@section('content')
    <x-ui.page :title="$classe->roomNbr" :subtitle="$subject->subjectName.' · '.($term?->termName ?? 'No active term')">
        <x-slot:actions><a class="btn btn-outline-secondary" href="{{ route('teacher') }}">Teaching overview</a></x-slot:actions>
    </x-ui.page>
    @if (! $term)<p class="notice notice-info">Grade entry is unavailable until an academic term is active.</p>@endif

    <x-ui.panel title="Class roster" description="Grades are whole numbers from 0 to 100.">
        <x-ui.table label="Class roster with grade submission">
            <thead><tr><th scope="col">Student</th><th scope="col">Grade</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
            <tbody>
                @forelse ($students as $student)
                    @php
                        $grade = $gradeStudents->get($student->getKey());
                        $canSubmit = $term && $grade === null;
                        $formId = 'grade-form-'.$student->getKey();
                    @endphp
                    <tr>
                        <th scope="row">{{ $student->fName }}</th>
                        <td>
                            @if ($canSubmit)
                                <form id="{{ $formId }}" action="{{ route('grades.store', [$student, $classe, $subject]) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="termID" value="{{ $term->getKey() }}">
                                    <input class="form-control grade-input" type="number" min="0" max="100" step="1" name="grade" aria-label="Grade for {{ $student->fName }}" required>
                                </form>
                            @else
                                <input class="form-control grade-input" type="number" value="{{ $grade }}" aria-label="Grade for {{ $student->fName }}" disabled>
                            @endif
                        </td>
                        <td><span class="grade-status {{ $grade !== null ? 'recorded' : '' }}">{{ $grade !== null ? 'Recorded' : ($term ? 'Missing' : 'Unavailable') }}</span></td>
                        <td><button class="btn btn-primary btn-sm" form="{{ $formId }}" type="submit" @disabled(! $canSubmit)>Submit</button></td>
                    </tr>
                @empty
                    <tr><td colspan="4">No students are enrolled in this class.</td></tr>
                @endforelse
            </tbody>
        </x-ui.table>
    </x-ui.panel>
@endsection
