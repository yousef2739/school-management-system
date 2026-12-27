<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>School dashboard</title>
    @vite(['resources/css/bootstrap.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i">
    <link rel="stylesheet" href="{{ asset('assets/css/ready.css') }}">
</head>
<body>
    <div class="wrapper">
        <header class="main-header">
            <div class="logo-header">
                <a href="{{ route('admin.dashboard') }}" class="logo">School Dashboard</a>
                <button class="navbar-toggler sidenav-toggler ms-auto" type="button" aria-controls="sidebar" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <button class="topbar-toggler more" type="button" aria-label="Toggle account menu" aria-expanded="false"><i class="la la-ellipsis-v"></i></button>
            </div>
            <nav class="navbar navbar-header navbar-expand-lg" aria-label="Account">
                <div class="container-fluid">
                    <ul class="navbar-nav topbar-nav ms-md-auto align-items-center">
                        <li class="nav-item dropdown">
                            <button type="button" class="btn btn-light dropdown-toggle profile-pic" data-bs-toggle="dropdown" aria-expanded="false">Administrator</button>
                            <ul class="dropdown-menu dropdown-user">
                                <li>
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button class="dropdown-item" type="submit">Logout</button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </nav>
        </header>
        <aside class="sidebar" id="sidebar">
            <div class="scrollbar-inner sidebar-wrapper">
                <nav aria-label="Administration">
                    <ul class="nav">
                        @foreach ([
                            ['Dashboard', route('admin.dashboard'), 'la-dashboard'],
                            ['Students', route('students.index'), 'la-users'],
                            ['Teachers', route('teachers.index'), 'la-keyboard-o'],
                            ['Classes', route('classes.index'), 'la-th'],
                            ['Subjects', route('subjects.index'), 'la-book'],
                            ['Academic Years', route('academic.years.index'), 'la-calendar'],
                            ['Terms', url('/terms'), 'la-bell'],
                            ['Reports', route('reports.index'), 'la-bar-chart'],
                        ] as [$name, $url, $icon])
                            <li class="nav-item @if (url()->current() === $url) active @endif">
                                <a href="{{ $url }}"><i class="la {{ $icon }}" aria-hidden="true"></i><p>{{ $name }}</p></a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            </div>
        </aside>
        @yield('content')
    </div>
    @stack('scripts')
</body>
</html>
