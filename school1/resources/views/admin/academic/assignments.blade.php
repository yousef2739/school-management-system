@extends('admin.academic.layout')
@section('title', 'Teaching assignments')

@section('content')
    <h1>Teaching assignments</h1>
    <p><a href="{{ route('teachers.show', $teacher) }}">{{ $teacher->fName }} {{ $teacher->lName }}</a></p>
    @if ($teacher->role === 'teacher')
        <h2 class="h5">{{ $yearId === null ? 'Legacy assignments' : 'Current assignments' }}</h2>
        <table class="table table-striped">
            <thead><tr><th>Class</th><th>Subject</th><th>Action</th></tr></thead>
            <tbody>
                @forelse ($current as $assignment)
                    <tr>
                        <td>{{ $assignment->roomNbr }}</td><td>{{ $assignment->subjectName }}</td>
                        <td>
                            <form action="{{ route('academic.assignments.destroy', $teacher) }}" method="POST">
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
        </table>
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
    @endif

    <h2 class="h5">Year assignment history</h2>
    <table class="table table-striped">
        <thead><tr><th>Year</th><th>Class</th><th>Subject</th><th>Recorded</th><th>Removed</th></tr></thead>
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
    </table>
    {{ $history->links() }}
@endsection
