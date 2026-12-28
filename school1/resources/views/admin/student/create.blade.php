@extends('layout.portal')
@section('title', 'Create student')

@section('content')
    <x-ui.page title="Create student" subtitle="Create a school account and choose the student’s class." />
    <x-ui.panel title="Student information">
        <form action="{{ route('students.store') }}" method="POST">
            @csrf
            <input type="hidden" name="academicYearID" value="{{ $yearId }}">
            @include('admin.accounts.profile-fields')
            <div class="form-section">
                <x-ui.select name="classeID" label="Class" :options="$classes->pluck('roomNbr', 'classeID')" placeholder="Choose a class" />
                @if ($classes->isEmpty())<p class="notice notice-info mt-2">No classes have available seats.</p>@endif
            </div>
            <div class="page-actions">
                <button type="submit" class="btn btn-primary" @disabled($classes->isEmpty())>Create student</button>
                <a href="{{ route('students.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </x-ui.panel>
@endsection
