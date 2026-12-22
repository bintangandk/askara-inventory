@php
    $tabs = [
        '' => 'All Statuses',
        'success' => 'Approved',
        'rejected' => 'Rejected',
    ];

    $activeLabel = $tabs[$activeStatus] ?? 'All Statuses';
@endphp

<div class="dropdown">
 <button class="btn-table-action dropdown-toggle" type="button" id="dropdownFilterStatus"
    data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-funnel"></i> {{ $activeLabel }}
 </button>
 <ul class="dropdown-menu" aria-labelledby="dropdownFilterStatus">
    @foreach ($tabs as $key => $label)
        @php
            $params = $key !== '' ? ['status' => $key] : [];
        @endphp
        <li>
            <a href="{{ route('transactions.index', $params) }}"
                class="dropdown-item {{ $activeStatus === $key ? 'active' : 'bg-light text-dark' }}">
                {{ $label }}
            </a>
        </li>
    @endforeach
</ul>
</div>
