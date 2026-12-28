@props(['points', 'maximum' => null, 'empty'])
@if ($points->isEmpty())
    <p class="empty-state">{{ $empty }}</p>
@else
    @php($scale = max(1, $maximum ?? $points->max('value')))
    <div hidden aria-hidden="true" data-trend="{{ json_encode($points->values()) }}" data-maximum="{{ $scale }}" class="ct-chart chart-shell"></div>
    <details class="chart-data" open data-chart-data>
        <summary>View chart data</summary>
        <x-ui.table label="Chart data">
            <thead><tr><th scope="col">Period</th><th scope="col">Value</th></tr></thead>
            <tbody>
                @foreach ($points as $point)
                    <tr><th scope="row">{{ $point['label'] }}</th><td class="num">{{ $point['value'] }}</td></tr>
                @endforeach
            </tbody>
        </x-ui.table>
    </details>
@endif
