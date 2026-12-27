@props(['points', 'maximum' => null, 'empty'])
@if ($points->isEmpty())
    <p>{{ $empty }}</p>
@else
    @php($scale = max(1, $maximum ?? $points->max('value')))
    <div hidden aria-hidden="true" data-trend="{{ json_encode($points->values()) }}" data-maximum="{{ $scale }}" class="ct-chart mb-3"></div>
    <table class="table table-sm">
        <thead><tr><th>Period</th><th>Value</th></tr></thead>
        <tbody>
            @foreach ($points as $point)
                <tr><td>{{ $point['label'] }}</td><td class="text-nowrap">{{ $point['value'] }}</td></tr>
            @endforeach
        </tbody>
    </table>
@endif
