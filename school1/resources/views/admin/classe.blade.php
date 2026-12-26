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
    <h1>Edit Year</h1>
    <form action="/classes" method="POST">
        @csrf
        <div class="mb-3">@error('schoolarYear')
            <span style="color: red">{{$message}}</span>
        @enderror
          <label for="exampleInputEmail1" class="form-label">Year</label>
          <input type="text" name="schoolarYear" class="form-control" id="exampleInputEmail1" aria-describedby="emailHelp">
        </div>
        <button type="submit" class="btn btn-primary">Submit</button>
      </form>

</body>

</html>