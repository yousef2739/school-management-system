@extends('admin.academic.layout')
@section('title', 'Teachers')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>Teachers</h1>
        <a href="{{ route('teachers.create') }}" class="btn btn-primary">Create teacher</a>
    </div>
    @if (session('success'))
        <p class="alert alert-success">{{ session('success') }}</p>
    @endif
    @if (session('delete'))
        <p class="alert alert-success">{{ session('delete') }}</p>
    @endif
    <form method="GET" action="{{ route('teachers.index') }}" class="d-flex align-items-end gap-3 mb-3">
        <div>
            <label for="teacher-status" class="form-label">Status</label>
            <select name="status" id="teacher-status" class="form-select">
                @foreach (['active' => 'Active', 'archived' => 'Archived', 'all' => 'All'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status', 'active') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-outline-primary">Filter</button>
    </form>
    <div class="table-responsive">
        <table class="table table-striped">
            <thead><tr><th>Name</th><th>Phone</th><th>Email</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse ($teachers as $teacher)
                    <tr>
                        <td>{{ $teacher->fName }} {{ $teacher->lName }}</td><td>{{ $teacher->phone }}</td><td>{{ $teacher->email }}</td>
                        <td>{{ $teacher->role === 'archived' ? 'Archived' : 'Active' }}</td>
                        <td><a class="btn btn-info btn-sm" href="{{ route('teachers.show', $teacher) }}">Show</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5">No matching teachers.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $teachers->links() }}
@endsection
