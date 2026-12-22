@props(['chartData'])

@php
    $items = $chartData['items'] ?? [];
@endphp

<x-shared::card title="Total Product Performance" subtitle="Performance of products based on stock availability"
    class="grow d-flex flex-column justify-content-between mb-0">
    @if (!$chartData['has_stock'])
        <x-shared::empty-state message="No available stock to display." icon="bi-pie-chart" />
    @else
        <div id="product-performance-chart"></div>

        <script type="application/json" id="product-performance-data">@json($chartData)</script>

        <div class="chart-legends-container">
            @foreach ($items as $item)
                <div class="chart-legend-item">
                    <span class="legend-dot" style="background-color: {{ $item['color'] }};"></span>
                    <span class="text-muted-green">
                        {{ $item['label'] }} ({{ $item['stock'] }} · {{ $item['percent'] }}%)
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</x-shared::card>
