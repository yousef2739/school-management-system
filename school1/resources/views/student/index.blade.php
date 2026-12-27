<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Document</title>
    @vite('resources/css/bootstrap.css')
</head>
<body>
    <form action="{{ route('logout') }}" method="POST" class="text-end p-2">
        @csrf
        <button type="submit" class="btn btn-outline-secondary">Logout</button>
    </form>
    <h1>{{$student->fName}}</h1>
    <table class="table table-striped">
        <tr>
            <th>Subject</th>
            @foreach ($terms as $term)
                <th>
                    {{ $term->termName }}
                    @if ($term->yearAssignment)
                        <small class="d-block">{{ $term->yearAssignment->year->name }}</small>
                    @endif
                </th>
            @endforeach
        </tr>
        @forelse ($subjects as $subject)
            <tr>
                <td>{{ $subject->subjectName }}</td>
                @foreach ($terms as $term)
                    <td>{{ $grades->get($subject->getKey())?->get($term->getKey())?->pluck('grade')->implode(', ') }}</td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ $terms->count() + 1 }}">No subjects are available for your current enrollment.</td></tr>
        @endforelse
    </table>
</body>
</html>
