@props(['transactions'])

<x-shared::card title="Transaction" class="h-100 grow">
    <x-slot:headerAction>
        <a href="{{ route('transactions.index') }}" class="text-decoration-none small fw-medium">
            Detail Transaction
        </a>
    </x-slot:headerAction>

    @if ($transactions->isEmpty())
        <x-shared::empty-state message="No transactions recorded yet." icon="bi-arrow-left-right" />
    @else
        <div class="transaction-list">
            @foreach ($transactions as $transaction)
                <x-modules::report.latest-transaction-item :transaction="$transaction" />
            @endforeach
        </div>
    @endif
</x-shared::card>
