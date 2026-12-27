@props(['title' => null, 'description' => null])
<section {{ $attributes->class(['panel']) }}>
    @if ($title || $description || isset($actions))
        <header class="panel-heading">
            <div>
                @if ($title)<h2>{{ $title }}</h2>@endif
                @if ($description)<p>{{ $description }}</p>@endif
            </div>
            @if (isset($actions))<div class="page-actions">{{ $actions }}</div>@endif
        </header>
    @endif
    <div class="panel-content">{{ $slot }}</div>
</section>
