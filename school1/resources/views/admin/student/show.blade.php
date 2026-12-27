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
   <h1 class="text-center">Student</h1>
   <p class="text-center"><a href="{{ route('academic.enrollments.show', $student) }}">Enrollment history</a></p>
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
            <th>Classe</th>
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
            <td>{{$student->classeID}}</td>
            {{-- <td>
                <a href="{{route('students.show' , $student->userID)}}"><button type="button" class="btn btn-info">Show</button></a>
            </td> --}}
        </tr>
        
            
        
   </table> 
  
 
</body>
</html>
