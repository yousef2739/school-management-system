@extends('admin.academic.layout')
@section('title', 'Academic Years')

@section('content')
    <h1>Academic Years</h1>
    @if ($unassignedTerms || $unlinkedGrades)
        <p class="alert alert-info">
            {{ $unassignedTerms }} term(s) have no recorded year.
            {{ $unlinkedGrades }} grade(s) have no recorded enrollment link.
        </p>
    @endif

    <table class="table table-striped">
        <thead><tr><th>Year</th><th>Starts</th><th>Ends</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($years as $year)
                <tr>
                    <td><a href="{{ route('academic.years.show', $year) }}">{{ $year->name }}</a></td>
                    <td>{{ $year->starts_on->toDateString() }}</td>
                    <td>{{ $year->ends_on->toDateString() }}</td>
                    <td>{{ $year->getKey() === $activeYearId ? 'Active' : ($year->closed_at ? 'Closed' : 'Planned') }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No academic years have been configured.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="h4">Create academic year</h2>
    <form action="{{ route('academic.years.store') }}" method="POST" class="row g-3 align-items-end">
        @csrf
        <div class="col-md-4">
            <label for="year-name" class="form-label">Year name</label>
            <input id="year-name" class="form-control" name="name" value="{{ old('name') }}" maxlength="80" required>
        </div>
        <div class="col-md-3">
            <label for="year-start" class="form-label">Start date</label>
            <input id="year-start" type="date" class="form-control" name="starts_on" value="{{ old('starts_on') }}" required>
        </div>
        <div class="col-md-3">
            <label for="year-end" class="form-label">End date</label>
            <input id="year-end" type="date" class="form-control" name="ends_on" value="{{ old('ends_on') }}" required>
        </div>
        <div class="col-md-2"><button class="btn btn-primary" type="submit">Create year</button></div>
    </form>
@endsection
