<div class="grow overflow-y-auto">
    <div class="sidebar-menu-section">
        <div class="sidebar-menu-title">Main Menu</div>
        <ul class="sidebar-menu-list">
            <li class="sidebar-menu-item">
                <a href="{{ route('inventory.index') }}"
                    class="sidebar-menu-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}"
                    title="Inventory Stock">
                    <i class="bi bi-table"></i>
                    <span>Inventory Stock</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a href="{{ route('reports.stock') }}"
                    class="sidebar-menu-link {{ request()->routeIs('reports.stock') ? 'active' : '' }}"
                    title="Report Stock">
                    <i class="bi bi-bar-chart"></i>
                    <span>Report Stock</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a href="{{ route('products.index') }}"
                    class="sidebar-menu-link {{ request()->routeIs('products.*') ? 'active' : '' }}"
                    title="Master Products">
                    <i class="bi bi-box-seam"></i>
                    <span>Master Products</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a href="{{ route('transactions.create') }}"
                    class="sidebar-menu-link {{ request()->routeIs('transactions.create') ? 'active' : '' }}"
                    title="New Transaction">
                    <i class="bi bi-plus-circle"></i>
                    <span>New Transaction</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a href="{{ route('transactions.index') }}"
                    class="sidebar-menu-link {{ request()->routeIs('transactions.index') ? 'active' : '' }}"
                    title="Transaction History">
                    <i class="bi bi-clock-history"></i>
                    <span>Transaction History</span>
                </a>
            </li>
        </ul>
    </div>
</div>
