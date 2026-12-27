@extends('admin.academic.layout')
@section('title', 'Enrollment History')

@section('content')
    <h1>Enrollment History</h1>
    <table class="table table-striped">
        <thead><tr><th>Student</th><th>Account status</th></tr></thead>
        <tbody>
            @forelse ($students as $student)
                <tr>
                    <td><a href="{{ route('academic.enrollments.show', $student) }}">{{ $student->fName }} {{ $student->lName }}</a></td>
                    <td>{{ $student->role === 'archived' ? 'Archived' : 'Current' }}</td>
                </tr>
            @empty
                <tr><td colspan="2">No students are available.</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $students->links() }}
@endsection
