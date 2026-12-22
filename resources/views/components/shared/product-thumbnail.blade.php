@props([
    'product' => null,
    'photoUrl' => null,
    'name' => '',
    'size' => 40,
])

@php
    $resolvedUrl = $photoUrl ?? ($product?->photo_url ?? null);
    $resolvedName = $name !== '' ? $name : ($product?->name ?? 'Product');
@endphp

@if ($resolvedUrl)
    <img src="{{ $resolvedUrl }}" alt="{{ $resolvedName }}" class="rounded border object-fit-cover"
        style="width: {{ $size }}px; height: {{ $size }}px;">
@else
    <div class="rounded border bg-light d-inline-flex align-items-center justify-content-center text-muted"
        style="width: {{ $size }}px; height: {{ $size }}px;" title="No photo">
        <i class="bi bi-image"></i>
    </div>
@endif
