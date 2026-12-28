@extends('layout.portal')
@section('title', 'Edit profile')

@section('content')
    <x-ui.page title="Edit profile" :subtitle="$account->fName.' '.$account->lName" />
    <x-ui.panel title="Profile information">
        <form method="POST" action="{{ route($kind.'.update', $account) }}">
            @csrf
            @method('PUT')
            @include('admin.accounts.profile-fields')
            <div class="page-actions mt-3">
                <button class="btn btn-primary" type="submit">Save profile</button>
                <a class="btn btn-outline-secondary" href="{{ route($kind.'.show', $account) }}">Cancel</a>
            </div>
        </form>
    </x-ui.panel>
@endsection
