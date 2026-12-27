@extends('admin.academic.layout')
@section('title', 'Students')

@section('content')
    <x-ui.page title="Students" subtitle="Search students and manage their school records.">
        <x-slot:actions><a href="{{ route('students.create') }}" class="btn btn-primary"><x-ui.icon name="plus" :size="16" /> Create student</a></x-slot:actions>
    </x-ui.page>
    <form method="GET" action="{{ route('students.index') }}" class="filter-bar">
        <div class="filter-field">
            <label class="form-label" for="student-search">Name or email</label>
            <input id="student-search" name="q" type="search" class="form-control" maxlength="100" value="{{ request('q') }}">
        </div>
        <div class="filter-field">
            <label class="form-label" for="student-status">Status</label>
            <select class="form-select" id="student-status" name="status">
                @foreach (['active' => 'Active', 'archived' => 'Archived', 'all' => 'All'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status', 'active') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field">
            <label class="form-label" for="student-class">Current class</label>
            <select class="form-select" id="student-class" name="classeID">
                <option value="">All classes</option>
                @foreach ($classes as $classe)
                    <option value="{{ $classe->getKey() }}" @selected(request('classeID') == $classe->getKey())>{{ $classe->roomNbr }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field"><button class="btn btn-outline-primary" type="submit">Filter</button></div>
    </form>

        <x-ui.table label="Student directory" :wide="true">
            <thead><tr><th scope="col">Name</th><th scope="col">Phone</th><th scope="col">Email</th><th scope="col">Current class</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
            <tbody>
                @forelse ($students as $student)
                    <tr>
                        <td>{{ $student->fName }} {{ $student->lName }}</td><td>{{ $student->phone }}</td><td>{{ $student->email }}</td>
                        <td>{{ $student->classe?->roomNbr ?? '—' }}</td><td>{{ $student->role === 'archived' ? 'Archived' : 'Active' }}</td>
                        <td><a class="btn btn-outline-primary btn-sm" href="{{ route('students.show', $student) }}">View record</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6">No matching students.</td></tr>
                @endforelse
            </tbody>
        </x-ui.table>
    {{ $students->links() }}
@endsection
