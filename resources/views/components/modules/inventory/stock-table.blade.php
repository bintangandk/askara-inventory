@props([
    'products',
    'activeStatus' => '',
    'search' => '',
    'threshold' => 10,
])

@php
    $statusLabels = [
        '' => 'All Statuses',
        'in-stock' => 'In Stock',
        'low-stock' => 'Low Stock',
        'out-of-stock' => 'Out of Stock',
        'below-threshold' => 'Stock < '.$threshold,
    ];

    $filterItems = [];
    foreach ($statusLabels as $key => $label) {
        $params = array_filter([
            'status' => $key !== '' ? $key : null,
            'search' => $search !== '' ? $search : null,
        ]);
        $filterItems[] = [
            'label' => $label,
            'url' => route('inventory.index', $params),
            'active' => $activeStatus === $key,
        ];
    }

    $activeLabel = $statusLabels[$activeStatus] ?? 'All Statuses';
@endphp

<div class="table-card-custom">
    <div class="table-header-control flex-wrap gap-3">
        <form method="GET" action="{{ route('inventory.index') }}" class="d-flex align-items-center gap-2">
            @if ($activeStatus !== '')
                <input type="hidden" name="status" value="{{ $activeStatus }}">
            @endif
            <div class="table-search-box">
                <i class="bi bi-search table-search-icon"></i>
                <input type="text" name="search" value="{{ $search }}" class="table-search-input"
                    placeholder="Search product code or name...">
            </div>
            <button type="submit" class="btn-table-action">Search</button>
        </form>

        <div class="table-filter-group">
            <x-shared::filter-tabs :items="$filterItems" :active-label="$activeLabel" />
        </div>
    </div>

    <div class="table-responsive">
        <table class="table-custom">
            <thead>
                <tr>
                    <th>Photo</th>
                    <th>Code</th>
                    <th>Product Name</th>
                    <th>Initial Stock</th>
                    <th>Total In</th>
                    <th>Total Out</th>
                    <th>Current Stock</th>
                    <th>Status</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>
                            <x-shared::product-thumbnail :product="$product" />
                        </td>
                        <td class="table-order-id">{{ $product->code }}</td>
                        <td class="table-product-name">{{ $product->name }}</td>
                        <td>{{ $product->initial_stock }}</td>
                        <td class="text-success fw-medium">+{{ $product->total_in }}</td>
                        <td class="text-danger fw-medium">-{{ $product->total_out }}</td>
                        <td class="table-amount">{{ $product->current_stock }}</td>
                        <td>
                            <x-shared::stock-status-badge :status="$product->stock_status" />
                        </td>
                        <td>
                            <div class="d-flex justify-content-center gap-1">
                                <a href="{{ route('transactions.create', ['code' => $product->code, 'type' => 'IN']) }}"
                                    class="table-btn-action" title="Restock (IN)">
                                    <i class="bi bi-box-arrow-in-down"></i>
                                </a>
                                <a href="{{ route('transactions.create', ['code' => $product->code, 'type' => 'OUT']) }}"
                                    class="table-btn-action" title="Stock Out (OUT)">
                                    <i class="bi bi-box-arrow-up"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <x-shared::empty-state message="No products match the selected filter." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="table-footer-control">
        <span class="table-pagination-info">
            @if ($products->total() > 0)
                Showing {{ $products->firstItem() }} - {{ $products->lastItem() }} of {{ $products->total() }} products
            @else
                No data available
            @endif
        </span>
        <div>
            {{ $products->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
