@props([
    'summary',
    'latestTransactions',
    'overview',
    'productPerformance',
])

<div class="row g-4">
    <div class="col-12">
        <div class="row g-4">
            <div class="col-md-4">
                <x-shared::stat-card
                    title="Total Product"
                    :value="$summary['total_products']"
                    subtext="produk terdaftar" />
            </div>
            <div class="col-md-4">
                <x-shared::stat-card
                    title="Total Overall Stock"
                    :value="$summary['total_overall_stock']"
                    subtext="unit stok akhir" />
            </div>
            <div class="col-md-4">
                <x-shared::stat-card
                    title="Low Stock Products"
                    :value="$summary['low_stock_count']"
                    :subtext="$summary['low_stock_subtext']" />
            </div>
        </div>
    </div>

    <div class="col-xl-9 col-lg-8">
        <div class="row g-4">
            <div class="col-md-7 d-flex flex-column">
                <x-modules::report.latest-transactions :transactions="$latestTransactions" />
            </div>
            <div class="col-md-5 d-flex flex-column">
                <x-modules::report.stock-overview
                    :rows="$overview['rows']"
                    :reconciliation="$overview['reconciliation']"
                    :has-data="$overview['has_data']" />
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-4">
        <div class="right-panel-wrapper d-flex flex-column gap-4 h-100">
            <x-modules::report.product-performance :chart-data="$productPerformance" />
        </div>
    </div>
</div>
