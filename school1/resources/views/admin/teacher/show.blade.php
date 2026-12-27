@extends('layout.portal')
@section('title', 'Teacher record')

@section('content')
    <x-ui.page :title="$teacher->fName.' '.$teacher->lName" subtitle="Teacher record">
        <x-slot:actions><a class="btn btn-outline-primary btn-sm" href="{{ route('academic.assignments.index', $teacher) }}">Teaching assignments</a></x-slot:actions>
    </x-ui.page>
    <x-ui.panel title="Teacher information">
        @include('admin.accounts.details', ['account' => $teacher, 'kind' => 'teachers'])
    </x-ui.panel>
@endsection
