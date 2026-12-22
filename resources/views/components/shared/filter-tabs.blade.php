@props([
    'items' => [],
    'activeLabel' => 'All Statuses',
    'id' => 'dropdownFilterStatus',
])

<div class="dropdown">
    <button class="btn-table-action dropdown-toggle" type="button" id="{{ $id }}"
        data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-funnel"></i> {{ $activeLabel }}
    </button>
    <ul class="dropdown-menu" aria-labelledby="{{ $id }}">
        @foreach ($items as $item)
            <li>
                <a class="dropdown-item {{ !empty($item['active']) ? 'active' : '' }}"
                    href="{{ $item['url'] }}">
                    {{ $item['label'] }}
                </a>
            </li>
        @endforeach
    </ul>
</div>
