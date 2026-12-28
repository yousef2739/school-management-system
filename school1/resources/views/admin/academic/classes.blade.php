@extends('admin.academic.layout')
@section('title', 'Classes')
@section('content')
    <x-ui.page title="Classes" subtitle="Manage the class catalog, curricula, and seat limits." />
    <x-ui.panel title="Class catalog">
    <x-ui.table label="Class catalog" :wide="true">
        <thead><tr><th scope="col">Room</th><th scope="col">Section</th><th scope="col">Curriculum</th><th scope="col">Enrolled</th><th scope="col">Capacity</th><th scope="col">Actions</th></tr></thead>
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
    </x-ui.table>
    {{ $classes->links() }}
    </x-ui.panel>
    <x-ui.panel title="Create class">
    <form class="row g-3 mb-4" action="{{ route('classes.store') }}" method="POST">
        @csrf
        @include('admin.academic.class-fields', ['classe' => null])
        <div><button class="btn btn-primary" type="submit">Create class</button></div>
    </form>
    </x-ui.panel>
    @if ($legacy)
        <x-ui.panel title="Legacy school year">
        <form class="d-flex flex-wrap gap-3 align-items-end" method="POST" action="{{ url('/classes') }}">
            @csrf
            <div>
                <label class="form-label" for="legacy-year">School year</label>
                <input class="form-control" id="legacy-year" name="schoolarYear" type="number" min="1000" max="3000" required>
            </div>
            <button class="btn btn-outline-primary" type="submit">Update school year</button>
        </form>
        </x-ui.panel>
    @endif
@endsection
