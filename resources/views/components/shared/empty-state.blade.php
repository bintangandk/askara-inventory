@props([
    'message' => 'No data available.',
    'icon' => 'bi-inbox',
])

<div class="text-center py-4 text-muted">
    <i class="bi {{ $icon }} fs-3 d-block mb-2 opacity-50"></i>
    <span>{{ $message }}</span>
</div>
