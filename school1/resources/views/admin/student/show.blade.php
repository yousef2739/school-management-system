@extends('layout.portal')
@section('title', 'Student record')

@section('content')
    <x-ui.page :title="$student->fName.' '.$student->lName" subtitle="Student record">
        <x-slot:actions>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('academic.enrollments.show', $student) }}">Enrollment history</a>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('academic.grades.index', $student) }}">Grades and corrections</a>
            <a class="btn btn-outline-primary btn-sm" href="{{ route('reports.transcript', $student) }}">Transcript</a>
        </x-slot:actions>
    </x-ui.page>
    <x-ui.panel title="Student information">
        @include('admin.accounts.details', ['account' => $student, 'kind' => 'students', 'extra' => ['Current class' => $student->classe?->roomNbr]])
    </x-ui.panel>
@endsection
