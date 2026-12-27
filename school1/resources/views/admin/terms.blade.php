@extends('admin.academic.layout')
@section('title', 'Terms')

@section('content')
    <x-ui.page title="Terms" subtitle="Choose which term is available for grade entry.">
        @if ($yearId !== null)
            <x-slot:actions><a class="btn btn-outline-primary" href="{{ route('academic.years.show', $yearId) }}">Manage active year</a></x-slot:actions>
        @endif
    </x-ui.page>
    <x-ui.panel title="Active term">
    @if ($terms->isNotEmpty())
        <form action="{{ url('/terms') }}" method="POST" class="row g-3 align-items-end">
            @csrf
            <div class="col-md-5">
                <label for="active-term" class="form-label">Academic term</label>
                <select id="active-term" name="termID" class="form-select" required>
                    @foreach ($terms as $term)
                        <option value="{{ $term->getKey() }}" @selected($term->active === 'yes')>
                            {{ $term->termName }}{{ $term->active === 'yes' ? ' (active)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3"><button class="btn btn-primary" type="submit">Activate term</button></div>
        </form>
    @else
        <p class="empty-state">No terms are available in the current academic calendar.</p>
    @endif
    </x-ui.panel>
@endsection
