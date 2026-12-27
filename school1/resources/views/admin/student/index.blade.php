@extends('admin.academic.layout')
@section('title', 'Students')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>Students</h1>
        <a href="{{ route('students.create') }}" class="btn btn-primary">Create student</a>
    </div>
    @if (session('success'))
        <p class="alert alert-success">{{ session('success') }}</p>
    @endif
    <form method="GET" action="{{ route('students.index') }}" class="row g-3 mb-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="student-search">Name or email</label>
            <input id="student-search" name="q" type="search" class="form-control" maxlength="100" value="{{ request('q') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="student-status">Status</label>
            <select class="form-select" id="student-status" name="status">
                @foreach (['active' => 'Active', 'archived' => 'Archived', 'all' => 'All'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status', 'active') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="student-class">Current class</label>
            <select class="form-select" id="student-class" name="classeID">
                <option value="">All classes</option>
                @foreach ($classes as $classe)
                    <option value="{{ $classe->getKey() }}" @selected(request('classeID') == $classe->getKey())>{{ $classe->roomNbr }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-outline-primary" type="submit">Filter</button></div>
    </form>
    <div class="table-responsive">
        <table class="table table-striped">
            <thead><tr><th>Name</th><th>Phone</th><th>Email</th><th>Current class</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse ($students as $student)
                    <tr>
                        <td>{{ $student->fName }} {{ $student->lName }}</td><td>{{ $student->phone }}</td><td>{{ $student->email }}</td>
                        <td>{{ $student->classe?->roomNbr ?? '—' }}</td><td>{{ $student->role === 'archived' ? 'Archived' : 'Active' }}</td>
                        <td><a class="btn btn-info btn-sm" href="{{ route('students.show', $student) }}">Show</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6">No matching students.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $students->links() }}
@endsection
