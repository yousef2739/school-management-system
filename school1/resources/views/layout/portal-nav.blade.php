<nav class="sidebar-nav" aria-label="Workspace">
    @foreach ($groups as $label => $links)
        <div class="nav-group">
            <p>{{ $label }}</p>
            @foreach ($links as [$name, $routeName, $icon, $pattern])
                <a href="{{ route($routeName) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif>
                    <x-ui.icon :name="$icon" :size="18" /><span>{{ $name }}</span>
                </a>
            @endforeach
        </div>
    @endforeach
</nav>
