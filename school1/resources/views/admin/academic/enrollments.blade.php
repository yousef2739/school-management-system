@extends('admin.academic.layout')
@section('title', 'Student Enrollment History')

@section('content')
    <x-ui.page :title="'Enrollment history for '.$student->fName.' '.$student->lName">
        <x-slot:actions><a class="btn btn-outline-secondary" href="{{ route('students.show', $student) }}">Student record</a></x-slot:actions>
    </x-ui.page>
    <x-ui.panel title="Enrollment records">
    <x-ui.table label="Enrollment history" :wide="true">
        <thead><tr><th scope="col">Academic year</th><th scope="col">Class</th><th scope="col">Started</th><th scope="col">Ended</th><th scope="col">Status</th></tr></thead>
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
    </x-ui.table>
    {{ $history->links() }}
    </x-ui.panel>

    @if ($student->role === 'student' && $activeYear)
        <x-ui.panel :title="'Assign or transfer for '.$activeYear->name">
        <form action="{{ route('academic.enrollments.store', $student) }}" method="POST" class="row g-3 align-items-end">
            @csrf
            <input name="academicYearID" type="hidden" value="{{ $activeYear->getKey() }}">
            <input name="expected_enrollment" type="hidden" value="{{ $current?->getKey() ?? 0 }}">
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
        @if ($current)
            <form method="POST" action="{{ route('academic.enrollments.destroy', $student) }}" class="scope-box mt-4">
                @csrf
                @method('DELETE')
                <input name="academicYearID" type="hidden" value="{{ $activeYear->getKey() }}">
                <input name="enrollmentID" type="hidden" value="{{ $current->getKey() }}">
                <div class="form-check mb-2">
                    <input id="confirm-withdrawal" class="form-check-input" name="confirm_withdrawal" value="1" type="checkbox" required>
                    <label for="confirm-withdrawal" class="form-check-label">Confirm withdrawal from the current class</label>
                </div>
                <button type="submit" class="btn btn-outline-danger">Close enrollment</button>
            </form>
        @endif
        </x-ui.panel>
    @elseif ($student->role === 'student')
        <p class="notice notice-info">Activate an academic year before assigning or transferring this student.</p>
    @endif
@endsection
