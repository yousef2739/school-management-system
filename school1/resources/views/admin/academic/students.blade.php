@extends('admin.academic.layout')
@section('title', 'Enrollment History')

@section('content')
    <x-ui.page title="Enrollment history" subtitle="Find a student’s current and historical class records." />
    <x-ui.panel title="Students">
    <x-ui.table label="Student enrollment records">
        <thead><tr><th scope="col">Student</th><th scope="col">Account status</th></tr></thead>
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
    </x-ui.table>
    {{ $students->links() }}
    </x-ui.panel>
@endsection
