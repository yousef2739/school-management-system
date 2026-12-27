@extends('admin.academic.layout')
@section('title', 'Manage term')
@section('content')
    <x-ui.page :title="'Manage term '.$term->termName" :subtitle="$year->name">
        <x-slot:actions><a class="btn btn-outline-secondary" href="{{ route('academic.years.show', $year) }}">Back to year</a></x-slot:actions>
    </x-ui.page>
    <x-ui.panel title="Term details">
    @if ($year->closed_at || $term->closure)
        <p class="notice notice-info">This period is closed.</p>
    @elseif ($term->active === 'yes')
        <form action="{{ route('academic.years.terms.close', [$year, $term]) }}" method="POST">
            @csrf
            <div class="form-check mb-3">
                <input id="confirm-term-close" class="form-check-input" type="checkbox" name="confirm_close" value="1" required>
                <label for="confirm-term-close" class="form-check-label">Confirm permanent closure of this term</label>
            </div>
            <button class="btn btn-danger" type="submit">Close term</button>
        </form>
    @else
        <form class="row g-3 mb-3" action="{{ route('academic.years.terms.update', [$year, $term]) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="col-md-4">
                <label for="edit-term-name" class="form-label">Term name</label>
                <input id="edit-term-name" class="form-control" name="termName" maxlength="50" value="{{ old('termName', $term->termName) }}" required>
            </div>
            <div class="col-md-4">
                <label for="edit-term-start" class="form-label">Start date</label>
                <input id="edit-term-start" type="date" class="form-control" name="starts_on" value="{{ old('starts_on', $term->pivot->starts_on) }}" required>
            </div>
            <div class="col-md-4">
                <label for="edit-term-end" class="form-label">End date</label>
                <input id="edit-term-end" type="date" class="form-control" name="ends_on" value="{{ old('ends_on', $term->pivot->ends_on) }}" required>
            </div>
            <div><button class="btn btn-primary" type="submit">Save term</button></div>
        </form>
        <form action="{{ route('academic.years.terms.destroy', [$year, $term]) }}" method="POST" data-confirm="Delete this unused term?">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger" type="submit">Delete unused term</button>
        </form>
    @endif
    </x-ui.panel>
@endsection
