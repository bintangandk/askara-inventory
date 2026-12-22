@props([
    'transaction',
])

@php
    $isIn = $transaction->type === \App\Enums\TransactionType::IN;
@endphp

<div class="transaction-item">
    <div class="me-3">
        <x-shared::product-thumbnail :product="$transaction->product" :size="40" />
    </div>
    <div class="transaction-info">
        <div class="transaction-name">
            {{ $transaction->product?->name ?? '-' }}
            <span class="text-muted-green small fw-normal">({{ $transaction->product?->code ?? '-' }})</span>
        </div>
        <div class="transaction-date d-flex align-items-center gap-2 mt-1">
            <span>{{ $transaction->created_at?->format('M d, Y • H:i') }}</span>
            <x-shared::transaction-type-badge :type="$transaction->type" />
        </div>
    </div>
    <div class="transaction-amount {{ $isIn ? 'text-success' : 'text-warning-emphasis' }}">
        {{ $isIn ? '+' : '−' }}{{ $transaction->quantity }}
    </div>
</div>
