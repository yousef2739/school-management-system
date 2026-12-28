<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Meridian</title>
    @vite('resources/css/bootstrap.css')
</head>
<body>
    <main class="print-paper">
        <p class="print-brand">Meridian · Academic records</p>
        @yield('content')
    </main>
</body>
</html>
