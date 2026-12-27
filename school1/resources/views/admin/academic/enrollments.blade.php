@extends('admin.academic.layout')
@section('title', 'Student Enrollment History')

@section('content')
    <h1>Enrollment history for {{ $student->fName }} {{ $student->lName }}</h1>
    <table class="table table-striped">
        <thead><tr><th>Academic year</th><th>Class</th><th>Started</th><th>Ended</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($history as $enrollment)
                <tr>
                    <td>{{ $enrollment->year?->name ?? 'Year not recorded' }}</td>
                    <td>{{ $enrollment->classe->roomNbr }}</td>
                    <td>{{ $enrollment->started_at?->toDateString() ?? 'Not recorded' }}</td>
                    <td>{{ $enrollment->ended_at?->toDateString() ?? '—' }}</td>
                    <td>{{ $enrollment->is_current ? 'Current' : 'Closed' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No enrollment records are available.</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $history->links() }}

    @if ($student->role === 'student' && $activeYear)
        <h2 class="h4">Assign or transfer for {{ $activeYear->name }}</h2>
        <form action="{{ route('academic.enrollments.store', $student) }}" method="POST" class="row g-3 align-items-end">
            @csrf
            <input name="academicYearID" type="hidden" value="{{ $activeYear->getKey() }}">
            <div class="col-md-5">
                <label for="enrollment-class" class="form-label">Class</label>
                <select id="enrollment-class" name="classeID" class="form-select" required>
                    <option value="">Select a class</option>
                    @foreach ($classes as $classe)
                        <option value="{{ $classe->getKey() }}" @selected(old('classeID') == $classe->getKey())>{{ $classe->roomNbr }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3"><button class="btn btn-primary" type="submit">Save enrollment</button></div>
        </form>
    @elseif ($student->role === 'student')
        <p>Activate an academic year before assigning or transferring this student.</p>
    @endif
@endsection
