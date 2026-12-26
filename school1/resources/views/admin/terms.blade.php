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
    <h1>Terms</h1>
    <form action="/terms" method="POST">
        @csrf
        <select name="termID" class="form-select" aria-label="Default select example">
            @foreach ($terms as $term)
                <option value="{{$term->termID}}">{{$term->termName}}</option>
            @endforeach
            <input type="submit" name="" id="">
        </select>
    </form>
</body>
</html>