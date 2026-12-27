@extends('admin.academic.layout')
@section('title', 'Student record')

@section('content')
    <h1>{{ $student->fName }} {{ $student->lName }}</h1>
    <div class="d-flex gap-3 mb-3">
        <a href="{{ route('academic.enrollments.show', $student) }}">Enrollment history</a>
        <a href="{{ route('academic.grades.index', $student) }}">Grades and corrections</a>
        <a href="{{ route('reports.transcript', $student) }}">Transcript</a>
    </div>
    @include('admin.accounts.details', ['account' => $student, 'kind' => 'students', 'extra' => ['Current class' => $student->classe?->roomNbr]])
@endsection
