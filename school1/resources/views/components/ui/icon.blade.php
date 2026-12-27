@props(['name', 'size' => 20])
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" {{ $attributes }}>
    @switch($name)
        @case('mark') <path d="M3 18V6l5-2 4 2 4-2 5 2v12l-5-2-4 2-4-2zM12 6v12M8 8v4M16 8v4"/> @break
        @case('home') <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/> @break
        @case('users') <circle cx="9" cy="8" r="3"/><path d="M3 20v-2a5 5 0 0 1 5-5h2a5 5 0 0 1 5 5v2m1-15a3 3 0 1 1 0 6m2 2a4 4 0 0 1 3 4v3"/> @break
        @case('person') <circle cx="12" cy="8" r="3"/><path d="M5 21v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2"/> @break
        @case('school') <path d="m2 10 10-5 10 5-10 5zM6 12v5c4 3 8 3 12 0v-5m4-2v7"/> @break
        @case('calendar') <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4m8-4v4m-8 7h2m4 0h2m-8 4h2"/> @break
        @case('book') <path d="M12 6c-3-2-6-2-9-1v14c3-1 6-1 9 1 3-2 6-2 9-1V5c-3-1-6-1-9 1zm0 0v14M6 9h3m6 0h3"/> @break
        @case('room') <path d="M3 21h18M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16M9 8h.01M15 8h.01M9 12h.01M15 12h.01M10 21v-5h4v5"/> @break
        @case('chart') <path d="M3 19h18M6 15v-4m6 4V5m6 10V8"/> @break
        @case('history') <path d="M3 12a9 9 0 1 1 3 7M3 12V6m0 6h6m3-5v5l3 2"/> @break
        @case('arrow') <path d="M4 12h15m-6-6 6 6-6 6"/> @break
        @case('logout') <path d="M10 17l5-5-5-5m5 5H3m9-9h6a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3h-6"/> @break
        @case('menu') <path d="M4 6h16M4 12h16M4 18h16"/> @break
        @case('close') <path d="m6 6 12 12M18 6 6 18"/> @break
        @case('plus') <path d="M12 5v14M5 12h14"/> @break
        @case('lock') <rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/> @break
        @case('file') <path d="M6 3h8l4 4v14H6zM14 3v5h4M9 12h6m-6 4h6"/> @break
        @case('check') <path d="m5 12 4 4L19 6"/> @break
    @endswitch
</svg>
