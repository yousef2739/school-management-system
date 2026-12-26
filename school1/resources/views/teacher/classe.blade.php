<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Document</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
</head>
<body>
    <h1 class="text-center">Classe : {{$classe->roomNbr}}</h1>
    <h3 class="text-center">Subject : {{$subject->subjectName}}</h3>
    @if (! $term)
        <p class="text-center">Grade entry is unavailable until an academic term is active.</p>
    @endif
    @error('grade')
        <p class="text-danger" role="alert">{{ $message }}</p>
    @enderror
    @error('termID')
        <p class="text-danger" role="alert">{{ $message }}</p>
    @enderror
    <table class="table table-striped">
        <tr>
            <th>Name</th>
            <th>Grade</th>
            <th>Term</th>
            <th>Submit</th>
        </tr>
        @foreach ($students as $student)
            @php
                $grade = $gradeStudents->get($student->getKey());
                $canSubmit = $term && $grade === null;
                $formId = 'grade-form-'.$student->getKey();
            @endphp
            <tr>
                <td>{{$student->fName}}</td>
                <td>
                    @if ($canSubmit)
                        <form id="{{ $formId }}" action="{{ route('grades.store', [$student, $classe, $subject]) }}" method="POST">
                            @csrf
                            <input type="number" min="0" max="100" step="1" name="grade" aria-label="Grade for {{ $student->fName }}" required>
                        </form>
                    @else
                        <input type="number" value="{{ $grade }}" aria-label="Grade for {{ $student->fName }}" disabled>
                    @endif
                </td>
                <td>
                    <select name="termID" form="{{ $formId }}" class="form-select" aria-label="Academic term" @disabled(! $canSubmit)>
                        <option value="{{ $term?->getKey() }}">{{ $term?->termName ?? 'No active term' }}</option>
                    </select>
                </td>
                <td><button class="btn btn-warning" form="{{ $formId }}" type="submit" @disabled(! $canSubmit)>Submit</button></td>
            </tr>
        @endforeach
    </table>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>
</html>
