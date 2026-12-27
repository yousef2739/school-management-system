@props(['label' => 'Table', 'wide' => false])
<div class="table-region" role="region" aria-label="{{ $label }}" tabindex="0">
    <table {{ $attributes->class(['table', 'data-table', 'data-table-wide' => $wide]) }}>{{ $slot }}</table>
</div>
@if ($wide)<p class="table-hint">Scroll horizontally to see all columns.</p>@endif
