@extends('admin.academic.layout')
@section('title', 'Teachers')

@section('content')
    <x-ui.page title="Teachers" subtitle="Review teacher accounts and teaching assignments.">
        <x-slot:actions><a href="{{ route('teachers.create') }}" class="btn btn-primary"><x-ui.icon name="plus" :size="16" /> Create teacher</a></x-slot:actions>
    </x-ui.page>
    <form method="GET" action="{{ route('teachers.index') }}" class="filter-bar">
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

        <x-ui.table label="Teacher directory" :wide="true">
            <thead><tr><th scope="col">Name</th><th scope="col">Phone</th><th scope="col">Email</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
            <tbody>
                @forelse ($teachers as $teacher)
                    <tr>
                        <td>{{ $teacher->fName }} {{ $teacher->lName }}</td><td>{{ $teacher->phone }}</td><td>{{ $teacher->email }}</td>
                        <td>{{ $teacher->role === 'archived' ? 'Archived' : 'Active' }}</td>
                        <td><a class="btn btn-outline-primary btn-sm" href="{{ route('teachers.show', $teacher) }}">View record</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5">No matching teachers.</td></tr>
                @endforelse
            </tbody>
        </x-ui.table>
    {{ $teachers->links() }}
@endsection
