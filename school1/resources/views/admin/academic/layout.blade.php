<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    @vite('resources/css/bootstrap.css')
</head>
<body>
    <main class="container py-4">
        <nav class="d-flex flex-wrap gap-3 mb-4" aria-label="Academic administration">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a>
            <a href="{{ route('academic.years.index') }}">Academic Years</a>
            <a href="{{ url('/terms') }}">Terms</a>
            <a href="{{ route('academic.enrollments.index') }}">Enrollment History</a>
            <a href="{{ route('students.index') }}">Students</a>
            <a href="{{ route('teachers.index') }}">Teachers</a>
            <a href="{{ route('classes.index') }}">Classes</a>
            <a href="{{ route('subjects.index') }}">Subjects</a>
            <a href="{{ route('reports.index') }}">Reports</a>
        </nav>

        @if (session('status'))
            <p class="alert alert-success" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul class="alert alert-danger ps-5" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        @yield('content')
    </main>
</body>
</html>
