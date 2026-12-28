@extends('layout.portal')
@section('title', 'Academic reports')

@section('content')
    <x-ui.page title="Academic reports" subtitle="Review academic records and export a filtered report." />
    <ul class="compact-list">
        @foreach ($reports as $key => $name)
            <li><a href="{{ route('reports.school', $key) }}"><x-ui.icon name="chart" /> {{ $name }} <x-ui.icon name="arrow" :size="16" /></a></li>
        @endforeach
        <li><a href="{{ route('students.index') }}"><x-ui.icon name="file" /> Find a student transcript <x-ui.icon name="arrow" :size="16" /></a></li>
    </ul>
@endsection
