@extends('admin.academic.layout')
@section('title', 'Subjects')
@section('content')
    <x-ui.page title="Subjects" subtitle="Manage subjects and the curricula they belong to." />
    <x-ui.panel title="Subject catalog">
    <x-ui.table label="Subject catalog">
        <thead><tr><th scope="col">Subject</th><th scope="col">Curricula</th><th scope="col">Actions</th></tr></thead>
        <tbody>
            @forelse ($subjects as $subject)
                <tr>
                    <td>{{ $subject->subjectName }}</td><td>{{ $subject->certificate_departments_count }}</td>
                    <td><a href="{{ route('subjects.edit', $subject) }}">Manage subject</a></td>
                </tr>
            @empty
                <tr><td colspan="3">No subjects.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    {{ $subjects->links() }}
    </x-ui.panel>
    <x-ui.panel title="Create subject">
    <form action="{{ route('subjects.store') }}" method="POST">
        @csrf
        @include('admin.academic.subject-fields', ['subject' => null])
        <button class="btn btn-primary" type="submit">Create subject</button>
    </form>
    </x-ui.panel>
@endsection
