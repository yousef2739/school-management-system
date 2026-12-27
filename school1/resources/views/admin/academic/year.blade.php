@extends('admin.academic.layout')
@section('title', $year->name)

@section('content')
    <h1>{{ $year->name }}</h1>
    <p>{{ $year->starts_on->toDateString() }} to {{ $year->ends_on->toDateString() }}</p>

    @if ($year->getKey() === $activeYearId)
        <p class="badge text-bg-success">Active year</p>
    @elseif ($year->closed_at)
        <p class="badge text-bg-secondary">Closed year</p>
    @else
        <form action="{{ route('academic.years.activate', $year) }}" method="POST" class="border rounded p-3 mb-4">
            @csrf
            <input name="expected_year" type="hidden" value="{{ $activeYearId }}">
            <p>Activation closes the current enrollments and active term. Assign students to their classes afterward.</p>
            <div class="form-check mb-3">
                <input id="confirm-rollover" class="form-check-input" type="checkbox" name="confirm_rollover" value="1" required>
                <label for="confirm-rollover" class="form-check-label">Confirm activation and rollover</label>
            </div>
            <button class="btn btn-primary" type="submit">Activate year</button>
        </form>
    @endif

    <h2 class="h4">Terms</h2>
    <table class="table table-striped">
        <thead><tr><th>Name</th><th>Starts</th><th>Ends</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($terms as $term)
                <tr>
                    <td>{{ $term->termName }}</td><td>{{ $term->pivot->starts_on }}</td>
                    <td>{{ $term->pivot->ends_on }}</td><td>{{ $term->active === 'yes' ? 'Active' : 'Inactive' }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No terms have been created for this year.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if (! $year->closed_at)
        <h2 class="h4">Create term</h2>
        <form action="{{ route('academic.years.terms.store', $year) }}" method="POST" class="row g-3 align-items-end">
            @csrf
            <div class="col-md-4">
                <label for="term-name" class="form-label">Term name</label>
                <input id="term-name" class="form-control" name="termName" value="{{ old('termName') }}" maxlength="50" required>
            </div>
            <div class="col-md-3">
                <label for="term-start" class="form-label">Start date</label>
                <input id="term-start" type="date" class="form-control" name="starts_on" value="{{ old('starts_on') }}" required>
            </div>
            <div class="col-md-3">
                <label for="term-end" class="form-label">End date</label>
                <input id="term-end" type="date" class="form-control" name="ends_on" value="{{ old('ends_on') }}" required>
            </div>
            <div class="col-md-2"><button class="btn btn-primary" type="submit">Create term</button></div>
        </form>
    @endif
@endsection
