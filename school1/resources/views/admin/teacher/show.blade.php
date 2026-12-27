@extends('admin.academic.layout')
@section('title', 'Teacher record')

@section('content')
    <h1>{{ $teacher->fName }} {{ $teacher->lName }}</h1>
    <p><a href="{{ route('academic.assignments.index', $teacher) }}">Teaching assignments</a></p>
    @include('admin.accounts.details', ['account' => $teacher, 'kind' => 'teachers'])
@endsection
