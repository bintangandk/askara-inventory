<div class="table-card-custom">
    <div class="table-header-control flex-wrap gap-3">
        <div>
            @include('components.modules.transactions.history-filter-tabs', [
                'activeStatus' => $activeStatus,
            ])
        </div>
        <div>
            <a href="{{ route('transactions.create') }}" class="btn-custom btn-custom-primary">
                <i class="bi bi-plus-lg me-1"></i> New Transaction
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table-custom">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Code</th>
                    <th>Product Name</th>
                    <th>Type</th>
                    <th>Quantity</th>
                    <th>Status</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transactions as $item)
                    @php
                        $isIn = $item->type === 'IN';
                        $isSuccess = $item->result_status === 'success';
                    @endphp
                    <tr>
                        <td class="text-muted small">
                            {{ \Illuminate\Support\Carbon::parse($item->created_at)->format('d M Y H:i:s') }}
                        </td>
                        <td class="table-order-id">{{ $item->product_code }}</td>
                        <td class="table-product-name">{{ $item->product_name }}</td>
                        <td>
                            @include('components.shared.badge', [
                                'class' => $isIn ? 'badge bg-primary-subtle text-primary' : 'badge bg-warning-subtle text-warning-emphasis',
                                'label' => $item->type,
                            ])
                        </td>
                        <td class="table-amount">{{ $item->quantity }}</td>
                        <td>
                            @include('components.shared.badge', [
                                'class' => $isSuccess ? 'badge-table success' : 'badge-table failed',
                                'label' => $isSuccess ? 'Approved' : 'Rejected',
                            ])
                        </td>
                        <td class="{{ $isSuccess ? 'text-muted' : 'text-danger' }}">
                            {{ $isSuccess ? '-' : $item->reason_message }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            No transaction history found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="table-footer-control">
        <span class="table-pagination-info">
            @if ($transactions->total() > 0)
                Showing {{ $transactions->firstItem() }} - {{ $transactions->lastItem() }} of {{ $transactions->total() }} transactions
            @else
                No data available
            @endif
        </span>
        <div>
            {{ $transactions->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
