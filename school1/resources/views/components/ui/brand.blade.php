@props(['href' => null])
<a class="brand" href="{{ $href ?? route('login') }}">
    <span class="brand-mark"><x-ui.icon name="mark" :size="22" /></span>
    <span>Meridian</span>
</a>
