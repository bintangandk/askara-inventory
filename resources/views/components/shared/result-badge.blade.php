@props([
    'result',
])

@php
    $isSuccess = $result === 'success';
@endphp

<span class="{{ $isSuccess ? 'badge-table success' : 'badge-table failed' }}">
    {{ $isSuccess ? 'Approved' : 'Rejected' }}
</span>
