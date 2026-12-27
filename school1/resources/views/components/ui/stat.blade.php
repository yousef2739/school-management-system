@props(['label', 'value', 'icon', 'tone' => 'blue', 'hint' => null])
<div class="metric">
    <div class="metric-top">
        <span class="metric-icon metric-{{ $tone }}"><x-ui.icon :name="$icon" /></span>
        <span class="metric-label">{{ $label }}</span>
    </div>
    <p class="metric-value">{{ $value }}</p>
    @if ($hint)<p class="metric-detail">{{ $hint }}</p>@endif
</div>
