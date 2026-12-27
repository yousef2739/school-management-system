@extends('admin.academic.layout')
@section('title', 'Academic Years')

@section('content')
    <x-ui.page title="Academic years" subtitle="Plan academic years and review the school calendar." />
    @if ($unassignedTerms || $unlinkedGrades)
        <p class="notice notice-info">
            Legacy records with missing links include {{ $unassignedTerms }} terms and {{ $unlinkedGrades }} grades.
        </p>
    @endif

    <x-ui.panel title="School calendar">
    <x-ui.table label="Academic years">
        <thead><tr><th scope="col">Year</th><th scope="col">Starts</th><th scope="col">Ends</th><th scope="col">Status</th></tr></thead>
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
    </x-ui.table>
    </x-ui.panel>

    <x-ui.panel title="Create academic year">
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
    </x-ui.panel>
@endsection
