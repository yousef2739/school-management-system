@extends('layout.portal')
@section('title', 'Create teacher')

@section('content')
    <x-ui.page title="Create teacher" subtitle="Create a school account and add class–subject assignments." />
    <x-ui.panel title="Teacher information">
        <form action="{{ route('teachers.store') }}" method="POST">
            @csrf
            <input type="hidden" name="academicYearID" value="{{ $yearId }}">
            @include('admin.accounts.profile-fields')
            <fieldset class="form-section" data-assignment-builder>
                <legend class="h5">Teaching assignments</legend>
                <p>Choose one class and one subject per assignment.</p>
                @php
                    $previousClasses = old('classeID', []);
                    $previousSubjects = old('subjectID', []);
                    $previousClasses = is_array($previousClasses) ? $previousClasses : [];
                    $previousSubjects = is_array($previousSubjects) ? $previousSubjects : [];
                    $rowCount = max(1, count($previousClasses), count($previousSubjects));
                @endphp
                <div data-assignment-list>
                    @for ($index = 0; $index < $rowCount; $index++)
                        @include('admin.teacher.assignment-fields', ['index' => $index, 'classId' => $previousClasses[$index] ?? null, 'subjectId' => $previousSubjects[$index] ?? null])
                    @endfor
                </div>
                <template>
                    @include('admin.teacher.assignment-fields', ['index' => 'new', 'classId' => null, 'subjectId' => null])
                </template>
                <button type="button" class="btn btn-outline-primary" data-add-assignment><x-ui.icon name="plus" :size="16" /> Add assignment</button>
            </fieldset>
            <div class="page-actions">
                <button type="submit" class="btn btn-primary">Create teacher</button>
                <a href="{{ route('teachers.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </x-ui.panel>
@endsection
