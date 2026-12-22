@props([
    'title',
    'value',
    'subtext' => null,
    'subtextClass' => 'text-muted-green',
])

<div class="card card-stat d-flex flex-column justify-content-between h-100">
    <div>
        <div class="card-header">
            <span class="stat-label">{{ $title }}</span>
        </div>
        <div class="stat-value">{{ $value }}</div>
    </div>
    @if ($subtext !== null && $subtext !== '')
        <div class="small mt-2 {{ $subtextClass }}">{{ $subtext }}</div>
    @endif
</div>
