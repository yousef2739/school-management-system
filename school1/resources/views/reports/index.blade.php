@extends('admin.academic.layout')
@section('title', 'Academic reports')

@section('content')
    <h1>Academic reports</h1>
    <ul>
        @foreach ($reports as $key => $name)
            <li><a href="{{ route('reports.school', $key) }}">{{ $name }}</a></li>
        @endforeach
        <li><a href="{{ route('students.index') }}">Find a student transcript</a></li>
    </ul>
@endsection
