@extends('admin.academic.layout')
@section('title', 'Manage subject')
@section('content')
    <x-ui.page :title="'Manage subject '.$subject->subjectName">
        <x-slot:actions><a class="btn btn-outline-secondary" href="{{ route('subjects.index') }}">Back to subjects</a></x-slot:actions>
    </x-ui.page>
    <x-ui.panel title="Subject details">
    <form action="{{ route('subjects.update', $subject) }}" method="POST" class="mb-3">
        @csrf
        @method('PUT')
        @include('admin.academic.subject-fields')
        <button class="btn btn-primary" type="submit">Save subject</button>
    </form>
    </x-ui.panel>
    <form action="{{ route('subjects.destroy', $subject) }}" method="POST" data-confirm="Delete this subject? Subjects with academic records are protected.">
        @csrf
        @method('DELETE')
        <button class="btn btn-outline-danger" type="submit">Delete unused subject</button>
    </form>
@endsection
