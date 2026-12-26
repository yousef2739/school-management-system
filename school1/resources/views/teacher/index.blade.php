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
    @foreach ($classes as $classe)
        <div class="text-center">
            <a href="classe/{{$classe->classeID}}/{{$classe->pivot->subjectID}}"><button type="button" class="btn btn-primary">{{$classe->roomNbr}}</button>
            </a>
        </div><br><br>
    @endforeach
</body>
</html>
