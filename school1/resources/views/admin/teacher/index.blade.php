<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Document</title>
    {{-- <script src="https://cdn.tailwindcss.com"></script> --}}
    @vite('resources/css/bootstrap.css')
</head>
<body>
   <h1 class="text-center">Teachers</h1>
   <h3>Create Teacher</h3>
   <a href="{{route("teachers.create")}}"><button type="button" class="btn btn-primary">Create</button></a>
   <table class="table table-striped">
        <tr>
            <th>First Name</th>
            <th>Last Name</th>
            {{-- <th>Father</th> --}}
            {{-- <th>Mother</th> --}}
            {{-- <th>Address</th> --}}
            <th>Phone</th>
            {{-- <th>Birthdate</th> --}}
            <th>Email</th>
            {{-- <th>Gender</th> --}}
            {{-- <th>Nationality</th> --}}
            {{-- <th>Classe</th> --}}
            <th>
                Actions
            </th>
        </tr>
        @forelse ($teachers as $teacher)
            <tr>
                <td>{{$teacher->fName}}</td>
                <td>{{$teacher->lName}}</td>
                {{-- <tteacherudent->father}}</td> --}}
                {{-- <tteacherudent->mother}}</td> --}}
                {{-- <tteacherudent->address}}</td> --}}
                <td>{{$teacher->phone}}</td>
                {{-- <tteacherudent->birthdate}}</td> --}}
                <td>{{$teacher->email}}</td>
                {{-- <td>{{$student->gender->genderName}}</td> --}}
                {{-- <td>{{$student->nationality->nationalityName}}</td> --}}
                {{-- <td>{{$student->classeID}}</td> --}}
                <td>
                    <a href="{{route('teachers.show' , $teacher->userID)}}"><button type="button" class="btn btn-info">Show</button></a>
                    <form style="display: inline" action="{{route('teachers.destroy' , $teacher->userID)}}" method="POST">
                        @csrf
                        @method("DELETE")
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            
        @endforelse
   </table> 
   @if (session('success'))
    <div class="alert alert-primary" role="alert">
        {{session('success')}}
    </div>
   @endif
   @if (session('delete'))
    <div class="alert alert-primary" role="alert">
        {{session('delete')}}
    </div>
   @endif
   <div>
    {{$teachers -> links()}}
</div>
</body>
</html>
