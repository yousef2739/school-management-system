@extends('admin.academic.layout')
@section('title', 'Subjects')
@section('content')
    <h1>Subjects</h1>
    <table class="table table-striped">
        <thead><tr><th>Subject</th><th>Curricula</th><th>Actions</th></tr></thead>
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
    </table>
    {{ $subjects->links() }}
    <h2 class="h5">Create subject</h2>
    <form action="{{ route('subjects.store') }}" method="POST">
        @csrf
        @include('admin.academic.subject-fields', ['subject' => null])
        <button class="btn btn-primary" type="submit">Create subject</button>
    </form>
@endsection
