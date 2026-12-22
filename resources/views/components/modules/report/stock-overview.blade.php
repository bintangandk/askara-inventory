@props([
    'rows' => [],
    'reconciliation' => [],
    'hasData' => false,
])

<x-shared::card title="Stock Product Overview" class="h-100 grow">
    <x-slot:headerAction>
        <a href="{{ route('inventory.index') }}" class="text-decoration-none small fw-medium">
            Detail Stock
        </a>
    </x-slot:headerAction>

    @if ($hasData)
        @foreach ($rows as $row)
            <x-shared::progress-row
                :label="$row['label']"
                :value="$row['value']"
                :percent="$row['percent']"
                :variant="$row['variant']" />
        @endforeach
    @else
        <x-shared::empty-state message="No overview data available." />
    @endif

    <div class="mt-3 pt-3 border-top small text-muted-green">
        Stok Awal {{ $reconciliation['initial_stock'] ?? 0 }}
        + Masuk {{ $reconciliation['total_in'] ?? 0 }}
        − Keluar {{ $reconciliation['total_out'] ?? 0 }}
        = <strong class="text-main">Stok Akhir {{ $reconciliation['final_stock'] ?? 0 }}</strong>
    </div>
</x-shared::card>
