<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Teacher dashboard</title>
    @vite('resources/css/bootstrap.css')
</head>
<body>
    <main class="container py-4">
        <form action="{{ route('logout') }}" method="POST" class="text-end">
            @csrf
            <button type="submit" class="btn btn-outline-secondary">Logout</button>
        </form>
        <h1>Teacher dashboard</h1>
        <p>{{ $year?->name ?? 'Legacy calendar' }} · {{ $term?->termName ?? 'No active term' }}</p>
        <p><a href="{{ route('teacher.report') }}">Teaching progress report</a></p>
        <h2 class="h5">My classes and subjects</h2>
        <x-analytics.progress :assignments="$assignments" :teacher="true" />
    </main>
</body>
</html>
