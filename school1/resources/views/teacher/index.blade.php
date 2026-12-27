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
    <h1 class="text-center">Teacher</h1>
    <h3 class="text-center">Classe</h3>
    @forelse ($assignments as $assignment)
        <div class="text-center">
            <a class="btn btn-primary" href="{{ route('teacher.classe', [$assignment->classeID, $assignment->subjectID]) }}">{{ $classes[$assignment->classeID]->roomNbr }}</a>
            <span class="ms-2">{{ $subjects[$assignment->subjectID]->subjectName }}</span>
        </div><br><br>
    @empty
        <p class="text-center">No teaching assignments.</p>
    @endforelse
</body>
</html>
