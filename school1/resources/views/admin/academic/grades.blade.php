@extends('admin.academic.layout')
@section('title', 'Grades and corrections')

@section('content')
    <h1>Grades and corrections</h1>
    <p><a href="{{ route('students.show', $student) }}">{{ $student->fName }} {{ $student->lName }}</a></p>
    @forelse ($grades as $record)
        @php($audit = $corrections->get($record->gradeID, collect()))
        <section class="border rounded p-3 mb-3">
            <h2 class="h5">{{ $record->subjectName }} · {{ $record->termName }} · {{ $record->roomNbr }}</h2>
            <p>Grade {{ $record->grade }}</p>
            @if (in_array($record->termID, $terms, true))
                <form method="POST" action="{{ route('academic.grades.update', [$student, $record->gradeID]) }}" class="row g-3 align-items-end">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="revision" value="{{ $audit->first()?->correctionID ?? 0 }}">
                    <div class="col-md-2">
                        <label class="form-label" for="grade-{{ $record->gradeID }}">New grade</label>
                        <input class="form-control" id="grade-{{ $record->gradeID }}" type="number" name="grade" min="0" max="100" step="1" required>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label" for="reason-{{ $record->gradeID }}">Reason for correction</label>
                        <input class="form-control" id="reason-{{ $record->gradeID }}" name="reason" minlength="5" maxlength="500" required>
                    </div>
                    <div class="col-md-3"><button class="btn btn-primary" type="submit">Correct grade</button></div>
                </form>
            @endif
            @if ($audit->isNotEmpty())
                <h3 class="h6 mt-3">Correction history</h3>
                <ul class="mb-0">
                    @foreach ($audit as $entry)
                        <li>{{ $entry->previous_grade }} → {{ $entry->new_grade }} · {{ $entry->reason }} · {{ $entry->fName }} {{ $entry->lName }} · {{ $entry->corrected_at }}</li>
                    @endforeach
                </ul>
            @endif
        </section>
    @empty
        <p>No grades recorded.</p>
    @endforelse
    {{ $grades->links() }}
@endsection
