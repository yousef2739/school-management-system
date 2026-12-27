@extends('admin.academic.layout')
@section('title', 'Edit profile')

@section('content')
    <h1>Edit profile</h1>
    <form method="POST" action="{{ route($kind.'.update', $account) }}" class="row g-3">
        @csrf
        @method('PUT')
        @foreach (['fName' => 'First name', 'lName' => 'Last name', 'father' => 'Father', 'mother' => 'Mother'] as $field => $label)
            <div class="col-md-6">
                <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                <input id="{{ $field }}" name="{{ $field }}" class="form-control" maxlength="15" required value="{{ old($field, $account->$field) }}">
            </div>
        @endforeach
        @foreach (['address' => ['Address', 'text', 100], 'phone' => ['Phone', 'tel', 8], 'email' => ['Email', 'email', 255], 'birthdate' => ['Birthdate', 'date', null]] as $field => [$label, $type, $length])
            <div class="col-md-6">
                <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" class="form-control" @if ($length) maxlength="{{ $length }}" @endif required value="{{ old($field, $account->$field) }}">
            </div>
        @endforeach
        @foreach (['genderID' => ['Gender', $genders->pluck('genderName', 'genderID')], 'nationalityID' => ['Nationality', $nationalities->pluck('nationalityName', 'nationalityID')]] as $field => [$label, $options])
            <div class="col-md-6">
                <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                <select id="{{ $field }}" name="{{ $field }}" class="form-select" required>
                    @foreach ($options as $id => $name)
                        <option value="{{ $id }}" @selected(old($field, $account->$field) == $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <div class="col-12">
            <button class="btn btn-primary" type="submit">Save profile</button>
            <a class="btn btn-outline-secondary" href="{{ route($kind.'.show', $account) }}">Cancel</a>
        </div>
    </form>
@endsection
