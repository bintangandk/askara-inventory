@props([
    'type',
])

@php
    $typeValue = $type instanceof \App\Enums\TransactionType ? $type->value : (string) $type;
    $isIn = $typeValue === 'IN';
    $badgeClass = $isIn ? 'badge bg-primary-subtle text-primary' : 'badge bg-warning-subtle text-warning-emphasis';
@endphp

<span class="{{ $badgeClass }}">{{ $typeValue }}</span>
