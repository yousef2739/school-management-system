<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f9ff">
    <title>Meridian · School management</title>
    @vite(['resources/css/bootstrap.css', 'resources/js/app.js'])
</head>
<body class="public-body">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="public-header">
        <nav class="public-wrap public-nav" aria-label="Main navigation">
            <x-ui.brand />
            <div class="public-nav-links">
                <a href="#workspaces">Workspaces</a>
                @auth
                    <a class="btn btn-primary" href="{{ route(match (auth()->user()->role) { 'admin' => 'admin.dashboard', 'teacher' => 'teacher', default => 'student.portal' }) }}">Open workspace</a>
                @else
                    <a class="btn btn-primary" href="{{ route('login', ['sign-in' => 1]) }}" data-open-dialog="sign-in" aria-haspopup="dialog">Sign in</a>
                @endauth
            </div>
        </nav>
    </header>
    <main id="main-content" tabindex="-1">
        <section class="public-wrap hero" aria-labelledby="hero-title">
            <div>
                <h1 id="hero-title">A clearer view of <span>school life.</span></h1>
                <p>Manage enrollment, teaching assignments, grades, and reports in one school workspace. Give teachers and students a focused place to do their work.</p>
                <a href="#workspaces" class="btn btn-outline-primary">Explore workspaces <x-ui.icon name="arrow" :size="17" /></a>
            </div>
            <div class="hero-visual">
                <img src="{{ asset('images/meridian-library.webp') }}" alt="Two educators preparing a lesson together in a school library" width="1200" height="900" fetchpriority="high">
            </div>
        </section>
        <section class="public-wrap public-features" id="workspaces" aria-labelledby="workspaces-title">
            <h2 id="workspaces-title">A workspace for each role</h2>
            <div class="public-feature-grid">
                @foreach ([
                    ['Administration', 'users', 'blue', 'Manage people, academic years, classes, and official reports.'],
                    ['Teaching', 'book', 'teal', 'See assigned classes, submit grades, and track missing results.'],
                    ['Students', 'school', 'violet', 'Review personal grades, enrollment history, and transcripts.'],
                ] as [$title, $icon, $tone, $description])
                    <article class="public-feature">
                        <span class="metric-icon metric-{{ $tone }}"><x-ui.icon :name="$icon" /></span>
                        <h3>{{ $title }}</h3>
                        <p>{{ $description }}</p>
                    </article>
                @endforeach
            </div>
        </section>
    </main>
    <footer class="public-wrap public-footer"><x-ui.brand /></footer>

    @guest
        <dialog id="sign-in" class="auth-dialog" aria-labelledby="sign-in-title"
            @if (request()->boolean('sign-in') || $errors->login->any()) open data-show-dialog @endif>
            <div class="auth-body">
                <div class="auth-top">
                    <x-ui.brand />
                    <a href="{{ route('login') }}" class="icon-button auth-close" aria-label="Close sign-in" data-close-dialog><x-ui.icon name="close" /></a>
                </div>
                <h2 id="sign-in-title">Sign in to Meridian</h2>
                <p>Use your school account to open your workspace.</p>
                <form action="{{ route('login.store') }}" method="POST" class="auth-form">
                    @csrf
                    <x-ui.field name="email" label="Email address" type="email" autocomplete="username" :maxlength="255" bag="login" />
                    <x-ui.field name="password" label="Password" type="password" autocomplete="current-password" minlength="8" bag="login" />
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1">
                        <label for="remember" class="form-check-label">Remember me on this device</label>
                    </div>
                    <button class="btn btn-primary" type="submit">Sign in <x-ui.icon name="arrow" :size="17" /></button>
                </form>
            </div>
        </dialog>
    @endguest
</body>
</html>
