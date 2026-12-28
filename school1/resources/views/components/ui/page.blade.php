@props(['title', 'subtitle' => null])
<header class="page-heading">
    <div>
        <h1>{{ $title }}</h1>
        @if ($subtitle)<p>{{ $subtitle }}</p>@endif
    </div>
    @if (isset($actions))<div class="page-actions">{{ $actions }}</div>@endif
</header>
