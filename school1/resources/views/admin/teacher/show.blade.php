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
   <h1 class="text-center">Teacher</h1>
   <table class="table table-striped">
        <tr>
            <th>First Name</th>
            <th>Last Name</th>
            <th>Father</th>
            <th>Mother</th>
            <th>Address</th>
            <th>Phone</th>
            <th>Birthdate</th>
            <th>Email</th>
            <th>Gender</th>
            <th>Nationality</th>
            {{-- <th>Classe</th> --}}
            {{-- <th>
                Actions
            </th> --}}
        </tr>
        <tr>
            <td>{{$student->fName}}</td>
            <td>{{$student->lName}}</td>
            <td>{{$student->father}}</td>
            <td>{{$student->mother}}</td>
            <td>{{$student->address}}</td>
            <td>{{$student->phone}}</td>
            <td>{{$student->birthdate}}</td>
            <td>{{$student->email}}</td>
            <td>{{$student->gender->genderName}}</td>
            <td>{{$student->nationality->nationalityName}}</td>
            {{-- <td>{{$student->classeID}}</td> --}}
            {{-- <td>
                <a href="{{route('students.show' , $student->userID)}}"><button type="button" class="btn btn-info">Show</button></a>
            </td> --}}
        </tr>
        
            
        
   </table> 
   <h1>Classes</h1>
   <table class="table table-striped">
        <tr>
            <th>Name</th>
        </tr>
        @foreach ($classes as $classe)
            <tr>
                <td>{{$classe->roomNbr}}</td>
            </tr>
        @endforeach
   </table> 
   <h1>Subjects</h1>
   <table class="table table-striped">
        <tr>
            <th>Name</th>
        </tr>
        @foreach ($subjects as $subject)
            <tr>
                <td>{{$subject->subjectName}}</td>
            </tr>
        @endforeach
   </table>
 
</body>
</html>
