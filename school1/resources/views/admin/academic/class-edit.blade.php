@extends('admin.academic.layout')
@section('title', 'Manage class')
@section('content')
    <h1>Manage class {{ $classe->roomNbr }}</h1>
    <form class="row g-3 mb-3" action="{{ route('classes.update', $classe) }}" method="POST">
        @csrf
        @method('PUT')
        @include('admin.academic.class-fields')
        <div><button class="btn btn-primary" type="submit">Save class</button></div>
    </form>
    <form action="{{ route('classes.destroy', $classe) }}" method="POST">
        @csrf
        @method('DELETE')
        <button class="btn btn-outline-danger" type="submit">Delete unused class</button>
    </form>
@endsection
