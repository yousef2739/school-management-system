@extends('admin.academic.layout')
@section('title', 'Manage subject')
@section('content')
    <h1>Manage subject {{ $subject->subjectName }}</h1>
    <form action="{{ route('subjects.update', $subject) }}" method="POST" class="mb-3">
        @csrf
        @method('PUT')
        @include('admin.academic.subject-fields')
        <button class="btn btn-primary" type="submit">Save subject</button>
    </form>
    <form action="{{ route('subjects.destroy', $subject) }}" method="POST">
        @csrf
        @method('DELETE')
        <button class="btn btn-outline-danger" type="submit">Delete unused subject</button>
    </form>
@endsection
