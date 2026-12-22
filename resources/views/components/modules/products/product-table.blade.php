@props(['products', 'search'])

<div class="table-card-custom">
    <div class="table-header-control flex-wrap gap-3">
        <form method="GET" action="{{ route('products.index') }}" class="d-flex align-items-center gap-2">
            <div class="table-search-box">
                <i class="bi bi-search table-search-icon"></i>
                <input type="text" name="search" value="{{ $search }}" class="table-search-input"
                    placeholder="Search product code or name...">
            </div>
            <button type="submit" class="btn-table-action">Search</button>
        </form>

        <div>
            <a href="{{ route('products.create') }}" class="btn-custom btn-custom-primary">
                <i class="bi bi-plus-lg me-1"></i> Add Product
            </a>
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
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>
                            @include('components.shared.product-thumbnail', ['product' => $product])
                        </td>
                        <td class="table-order-id">{{ $product->code }}</td>
                        <td class="table-product-name">{{ $product->name }}</td>
                        <td>{{ $product->initial_stock }}</td>
                        <td>
                            <div class="d-flex justify-content-center gap-2">
                                <a href="{{ route('products.edit', $product) }}" class="btn-custom btn-custom-outline-primary"
                                    title="Edit Product">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="POST" action="{{ route('products.destroy', $product) }}"
                                    data-confirm
                                    data-confirm-title="Delete product?"
                                    data-confirm-text="Delete product {{ strtoupper(trim($product->code)) }} - {{ $product->name }}? This action cannot be undone."
                                    data-confirm-button="Yes, delete"
                                    data-confirm-variant="danger"
                                    data-confirm-icon="warning"
                                    data-confirm-focus-cancel="true">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-custom btn-custom-outline-danger" title="Delete Product">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                            No products found.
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
