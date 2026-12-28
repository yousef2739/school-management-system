@extends('admin.academic.layout')
@section('title', 'Manage class')
@section('content')
    <x-ui.page :title="'Manage class '.$classe->roomNbr">
        <x-slot:actions><a class="btn btn-outline-secondary" href="{{ route('classes.index') }}">Back to classes</a></x-slot:actions>
    </x-ui.page>
    <x-ui.panel title="Class details">
    <form class="row g-3 mb-3" action="{{ route('classes.update', $classe) }}" method="POST">
        @csrf
        @method('PUT')
        @include('admin.academic.class-fields')
        <div><button class="btn btn-primary" type="submit">Save class</button></div>
    </form>
    </x-ui.panel>
    <form action="{{ route('classes.destroy', $classe) }}" method="POST" data-confirm="Delete this class? Classes with academic records are protected.">
        @csrf
        @method('DELETE')
        <button class="btn btn-outline-danger" type="submit">Delete unused class</button>
    </form>
@endsection
