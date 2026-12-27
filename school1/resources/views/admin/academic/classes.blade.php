@extends('admin.academic.layout')
@section('title', 'Classes')
@section('content')
    <h1>Classes</h1>
    <table class="table table-striped">
        <thead><tr><th>Room</th><th>Section</th><th>Curriculum</th><th>Enrolled</th><th>Capacity</th><th>Actions</th></tr></thead>
        <tbody>
            @forelse ($classes as $classe)
                <tr>
                    <td>{{ $classe->roomNbr }}</td><td>{{ $sections[$classe->sectionID] }}</td>
                    <td>{{ $programs[$classe->certificateDepartmentID] }}</td><td>{{ $classe->nbrStud }}</td><td>{{ $classe->maxNbrStud }}</td>
                    <td><a href="{{ route('classes.edit', $classe) }}">Manage class</a></td>
                </tr>
            @empty
                <tr><td colspan="6">No classes.</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $classes->links() }}
    <h2 class="h5">Create class</h2>
    <form class="row g-3 mb-4" action="{{ route('classes.store') }}" method="POST">
        @csrf
        @include('admin.academic.class-fields', ['classe' => null])
        <div><button class="btn btn-primary" type="submit">Create class</button></div>
    </form>
    @if ($legacy)
        <h2 class="h5">Legacy school year</h2>
        <form class="d-flex gap-3 align-items-end" method="POST" action="{{ url('/classes') }}">
            @csrf
            <div>
                <label class="form-label" for="legacy-year">School year</label>
                <input class="form-control" id="legacy-year" name="schoolarYear" type="number" min="1000" max="3000" required>
            </div>
            <button class="btn btn-outline-primary" type="submit">Update school year</button>
        </form>
    @endif
@endsection
