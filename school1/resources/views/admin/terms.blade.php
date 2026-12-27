@extends('admin.academic.layout')
@section('title', 'Terms')

@section('content')
    <h1>Terms</h1>
    @if ($yearId !== null)
        <p><a href="{{ route('academic.years.show', $yearId) }}">Manage terms for the active year</a></p>
    @endif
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
        <p>No terms are available in the current academic calendar.</p>
    @endif
@endsection
