@php
    $role = auth()->user()->role;
    $person = auth()->user();
    $home = match ($role) { 'admin' => 'admin.dashboard', 'teacher' => 'teacher', default => 'student.portal' };
    $groups = match ($role) {
        'admin' => [
            'Overview' => [['Dashboard', 'admin.dashboard', 'home', 'admin.dashboard'], ['Reports', 'reports.index', 'chart', 'reports.*']],
            'People' => [['Students', 'students.index', 'school', 'students.*'], ['Teachers', 'teachers.index', 'users', 'teachers.*']],
            'Academics' => [
                ['Academic years', 'academic.years.index', 'calendar', 'academic.years.*'],
                ['Terms', 'academic.terms.index', 'calendar', 'academic.terms.*'],
                ['Classes', 'classes.index', 'room', 'classes.*'], ['Subjects', 'subjects.index', 'book', 'subjects.*'],
                ['Enrollment', 'academic.enrollments.index', 'history', 'academic.enrollments.*'],
            ],
        ],
        'teacher' => ['Teaching' => [['Dashboard', 'teacher', 'home', 'teacher'], ['Teaching progress', 'teacher.report', 'chart', 'teacher.report']]],
        default => ['Learning' => [['Dashboard', 'student.portal', 'home', 'student.portal'], ['My transcript', 'student.transcript', 'file', 'student.transcript']]],
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101f38">
    <title>@yield('title', 'Workspace') · Meridian</title>
    @vite(['resources/css/bootstrap.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="app-body">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <aside class="app-sidebar">
        <div class="sidebar-brand"><x-ui.brand :href="route($home)" /></div>
        @include('layout.portal-nav')
    </aside>
    <dialog class="mobile-nav" id="mobile-navigation" aria-labelledby="navigation-title">
        <div class="sidebar-brand">
            <span id="navigation-title"><x-ui.brand :href="route($home)" /></span>
            <button type="button" class="icon-button sidebar-close" data-close-dialog aria-label="Close navigation"><x-ui.icon name="close" /></button>
        </div>
        @include('layout.portal-nav')
    </dialog>
    <div class="app-frame">
        <header class="app-topbar">
            <button type="button" class="icon-button menu-button" data-open-dialog="mobile-navigation" aria-controls="mobile-navigation" aria-haspopup="dialog" aria-label="Open navigation">
                <x-ui.icon name="menu" />
            </button>
            <span class="workspace-name">{{ $role === 'admin' ? 'Administration' : ucfirst($role).' workspace' }}</span>
            <div class="account">
                <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($person->fName, 0, 1).mb_substr($person->lName, 0, 1)) }}</span>
                <span class="account-name">{{ $person->fName }} {{ $person->lName }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="icon-button" title="Sign out" aria-label="Sign out"><x-ui.icon name="logout" :size="18" /></button>
                </form>
            </div>
        </header>
        <main id="main-content" class="app-content" tabindex="-1">
            <x-ui.alerts />
            @yield('content')
        </main>
        <footer class="app-footer">Meridian</footer>
    </div>
    <dialog class="confirm-dialog" id="confirmation" aria-labelledby="confirmation-title" aria-describedby="confirmation-message">
        <form method="dialog">
            <h2 id="confirmation-title">Confirm action</h2>
            <p id="confirmation-message"></p>
            <div class="page-actions">
                <button value="cancel" class="btn btn-outline-secondary" autofocus>Cancel</button>
                <button value="confirm" class="btn btn-danger">Confirm</button>
            </div>
        </form>
    </dialog>
    @stack('scripts')
</body>
</html>
