@extends('admin.academic.layout')
@section('title', $year->name)

@section('content')
    <x-ui.page :title="$year->name" :subtitle="$year->starts_on->toDateString().' to '.$year->ends_on->toDateString()">
        <x-slot:actions><a class="btn btn-outline-secondary" href="{{ route('academic.years.index') }}">Back to academic years</a></x-slot:actions>
    </x-ui.page>

    @if ($year->getKey() === $activeYearId)
        <p class="badge text-bg-success">Active year</p>
    @elseif ($year->closed_at)
        <p class="badge text-bg-secondary">Closed year</p>
    @else
        <form action="{{ route('academic.years.activate', $year) }}" method="POST" class="scope-box">
            @csrf
            <input name="expected_year" type="hidden" value="{{ $activeYearId }}">
            <p>Activation closes the current enrollments and active term. Current teacher assignments carry forward. Assign students to their classes afterward.</p>
            <div class="form-check mb-3">
                <input id="confirm-rollover" class="form-check-input" type="checkbox" name="confirm_rollover" value="1" required>
                <label for="confirm-rollover" class="form-check-label">Confirm activation and rollover</label>
            </div>
            <button class="btn btn-primary" type="submit">Activate year</button>
        </form>
    @endif

    <x-ui.panel title="Terms">
    <x-ui.table label="Academic terms">
        <thead><tr><th scope="col">Name</th><th scope="col">Starts</th><th scope="col">Ends</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
        <tbody>
            @forelse ($terms as $term)
                <tr>
                    <td>{{ $term->termName }}</td><td>{{ $term->pivot->starts_on }}</td>
                    <td>{{ $term->pivot->ends_on }}</td>
                    <td>{{ $year->closed_at || $term->closure ? 'Closed' : ($term->active === 'yes' ? 'Active' : 'Inactive') }}</td>
                    <td><a href="{{ route('academic.years.terms.edit', [$year, $term]) }}">Manage {{ $term->termName }}</a></td>
                </tr>
            @empty
                <tr><td colspan="5">No terms have been created for this year.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    </x-ui.panel>

    @if (! $year->closed_at)
        <x-ui.panel title="Create term">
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
        </x-ui.panel>

        <details class="scope-box">
            <summary>Manage year details</summary>
            <form action="{{ route('academic.years.update', $year) }}" method="POST" class="row g-3 align-items-end my-2">
                @csrf
                @method('PUT')
                <div class="col-md-4">
                    <label for="edit-year-name" class="form-label">Year name</label>
                    <input id="edit-year-name" name="name" class="form-control" value="{{ $year->name }}" maxlength="80" required>
                </div>
                <div class="col-md-3">
                    <label for="edit-year-start" class="form-label">Year start</label>
                    <input id="edit-year-start" name="starts_on" type="date" class="form-control" value="{{ $year->starts_on->toDateString() }}" required @readonly($year->getKey() === $activeYearId)>
                </div>
                <div class="col-md-3">
                    <label for="edit-year-end" class="form-label">Year end</label>
                    <input id="edit-year-end" name="ends_on" type="date" class="form-control" value="{{ $year->ends_on->toDateString() }}" required @readonly($year->getKey() === $activeYearId)>
                </div>
                <div class="col-md-2"><button class="btn btn-primary" type="submit">Save year</button></div>
            </form>
            @if ($year->getKey() !== $activeYearId && $terms->isEmpty())
                <form action="{{ route('academic.years.destroy', $year) }}" method="POST" data-confirm="Delete this unused academic year?">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-outline-danger" type="submit">Delete unused year</button>
                </form>
            @endif
        </details>
    @endif
@endsection
