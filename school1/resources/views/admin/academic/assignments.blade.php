@extends('admin.academic.layout')
@section('title', 'Teaching assignments')

@section('content')
    <x-ui.page title="Teaching assignments" :subtitle="$teacher->fName.' '.$teacher->lName">
        <x-slot:actions><a class="btn btn-outline-secondary" href="{{ route('teachers.show', $teacher) }}">Teacher record</a></x-slot:actions>
    </x-ui.page>
    @if ($teacher->role === 'teacher')
        <x-ui.panel :title="$yearId === null ? 'Legacy assignments' : 'Current assignments'">
        <x-ui.table label="Teaching assignments" :wide="true">
            <thead><tr><th scope="col">Class</th><th scope="col">Subject</th><th scope="col">Action</th></tr></thead>
            <tbody>
                @forelse ($current as $assignment)
                    <tr>
                        <td>{{ $assignment->roomNbr }}</td><td>{{ $assignment->subjectName }}</td>
                        <td>
                            <form action="{{ route('academic.assignments.destroy', $teacher) }}" method="POST" data-confirm="Remove this teaching assignment? Historical grades will be retained.">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="academicYearID" value="{{ $yearId }}">
                                <input type="hidden" name="classeID" value="{{ $assignment->classeID }}">
                                <input type="hidden" name="subjectID" value="{{ $assignment->subjectID }}">
                                <button class="btn btn-outline-danger btn-sm" type="submit">Remove assignment</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3">No current assignments.</td></tr>
                @endforelse
            </tbody>
        </x-ui.table>
        <form action="{{ route('academic.assignments.store', $teacher) }}" method="POST" class="row g-3 align-items-end mb-4">
            @csrf
            <input type="hidden" name="academicYearID" value="{{ $yearId }}">
            <div class="col-md-5">
                <label for="assignment-class" class="form-label">Class</label>
                <select name="classeID" id="assignment-class" class="form-select" required>
                    @foreach ($classes as $classe)
                        <option value="{{ $classe->getKey() }}" @selected(old('classeID') == $classe->getKey())>{{ $classe->roomNbr }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label for="assignment-subject" class="form-label">Subject</label>
                <select name="subjectID" id="assignment-subject" class="form-select" required>
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->getKey() }}" @selected(old('subjectID') == $subject->getKey())>{{ $subject->subjectName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-primary" type="submit">Add assignment</button></div>
        </form>
        </x-ui.panel>
    @endif

    <x-ui.panel title="Year assignment history">
    <x-ui.table label="Assignment history by year" :wide="true">
        <thead><tr><th scope="col">Year</th><th scope="col">Class</th><th scope="col">Subject</th><th scope="col">Recorded</th><th scope="col">Removed</th></tr></thead>
        <tbody>
            @forelse ($history as $assignment)
                <tr>
                    <td>{{ $assignment->name }}</td><td>{{ $assignment->roomNbr }}</td><td>{{ $assignment->subjectName }}</td>
                    <td>{{ $assignment->created_at ?? '—' }}</td><td>{{ $assignment->removed_at ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No year-specific assignments.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    {{ $history->links() }}
    </x-ui.panel>
@endsection
