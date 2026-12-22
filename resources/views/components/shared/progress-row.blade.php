@props([
    'label',
    'value',
    'percent' => 0,
    'variant' => 'lime',
])

@php
    $clampedPercent = max(0, min(100, (int) $percent));
    $barClass = $variant === 'orange' ? 'bg-brand-orange' : 'bg-lime-accent';
@endphp

<div class="progress-container">
    <div class="progress-label-row">
        <span class="progress-label">{{ $label }}</span>
        <span class="progress-value">{{ $value }} <span class="text-muted-green fw-normal small">({{ $clampedPercent }}%)</span></span>
    </div>
    <div class="progress" role="progressbar" aria-label="{{ $label }}" aria-valuenow="{{ $clampedPercent }}"
        aria-valuemin="0" aria-valuemax="100">
        <div class="progress-bar {{ $barClass }}" style="width: {{ $clampedPercent }}%"></div>
    </div>
</div>
