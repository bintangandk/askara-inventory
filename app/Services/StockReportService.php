<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\Product;
use App\Models\RejectedTransaction;
use App\Models\StockTransaction;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StockReportService
{
    private const CHART_COLORS = [
        '#B4F105',
        '#072F1F',
        '#F97316',
        '#22C55E',
        '#6C7E75',
        '#CBD5E1',
    ];

    /**
     * @return array{
     *     total_products: int,
     *     total_overall_stock: int,
     *     low_stock_count: int,
     *     out_of_stock_count: int,
     *     low_stock_subtext: string
     * }
     */
    public function getSummaryCards(): array
    {
        $threshold = (int) config('inventory.low_stock_threshold');
        $totals = DB::query()
            ->fromSub(Product::query()->withStock(), 'products_with_stock')
            ->select([])
            ->selectRaw('COUNT(*) as total_products')
            ->selectRaw('COALESCE(SUM(current_stock), 0) as total_overall_stock')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN current_stock >= 1 AND current_stock < ?'
                    .' THEN 1 ELSE 0 END), 0) as low_stock_count',
                [$threshold],
            )
            ->selectRaw('COALESCE(SUM(CASE WHEN current_stock <= 0 THEN 1 ELSE 0 END), 0) as out_of_stock_count')
            ->first();

        if ($totals === null) {
            throw new RuntimeException('The stock summary aggregate did not return a result.');
        }

        $lowStockCount = (int) $totals->low_stock_count;
        $outOfStockCount = (int) $totals->out_of_stock_count;

        return [
            'total_products' => (int) $totals->total_products,
            'total_overall_stock' => (int) $totals->total_overall_stock,
            'low_stock_count' => $lowStockCount,
            'out_of_stock_count' => $outOfStockCount,
            'low_stock_subtext' => $lowStockCount === 0 && $outOfStockCount === 0
                ? 'Semua produk aman'
                : $outOfStockCount.' Out of Stock',
        ];
    }

    /**
     * @return EloquentCollection<int, StockTransaction>
     */
    public function getLatestTransactions(): EloquentCollection
    {
        return StockTransaction::query()
            ->with('product:id,code,name,photo_path')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get();
    }

    /**
     * @return array{
     *     rows: list<array{label: string, value: int, percent: int, variant: string}>,
     *     reconciliation: array{initial_stock: int, total_in: int, total_out: int, final_stock: int},
     *     has_data: bool
     * }
     */
    public function getStockOverview(): array
    {
        $productTotals = DB::query()
            ->fromSub(Product::query()->withStock(), 'products_with_stock')
            ->leftJoinSub(
                StockTransaction::query()->select('product_id')->distinct(),
                'products_with_movement',
                'products_with_stock.id',
                '=',
                'products_with_movement.product_id',
            )
            ->select([])
            ->selectRaw('COUNT(*) as total_products')
            ->selectRaw('COALESCE(SUM(products_with_stock.initial_stock), 0) as initial_stock')
            ->selectRaw('COALESCE(SUM(products_with_stock.current_stock), 0) as final_stock')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN products_with_stock.current_stock <= 0 THEN 1 ELSE 0 END), 0) as '
                    .'out_of_stock_count',
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN products_with_movement.product_id IS NULL THEN 1 ELSE 0 END), 0) as '
                    .'without_movement_count',
            )
            ->first();

        $transactionTotals = StockTransaction::query()
            ->select([])
            ->selectRaw('COUNT(*) as successful_count')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as total_in',
                [TransactionType::IN->value],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as total_out',
                [TransactionType::OUT->value],
            )
            ->first();

        if ($productTotals === null || $transactionTotals === null) {
            throw new RuntimeException('The stock overview aggregate did not return a result.');
        }

        $rejectedCount = RejectedTransaction::query()->count();
        $totalProducts = (int) $productTotals->total_products;
        $totalIn = (int) $transactionTotals->total_in;
        $totalOut = (int) $transactionTotals->total_out;
        $successfulCount = (int) $transactionTotals->successful_count;
        $totalMovements = $successfulCount + $rejectedCount;
        $movementQuantity = $totalIn + $totalOut;
        $hasData = $totalProducts > 0 || $totalMovements > 0;

        return [
            'rows' => [
                [
                    'label' => 'Product In',
                    'value' => $totalIn,
                    'percent' => $this->percentage($totalIn, $movementQuantity),
                    'variant' => 'lime',
                ],
                [
                    'label' => 'Product Out',
                    'value' => $totalOut,
                    'percent' => $this->percentage($totalOut, $movementQuantity),
                    'variant' => 'lime',
                ],
                [
                    'label' => 'Successful Transactions',
                    'value' => $successfulCount,
                    'percent' => $this->percentage($successfulCount, $totalMovements),
                    'variant' => 'lime',
                ],
                [
                    'label' => 'Rejected Transactions',
                    'value' => $rejectedCount,
                    'percent' => $this->percentage($rejectedCount, $totalMovements),
                    'variant' => 'orange',
                ],
                [
                    'label' => 'Out of Stock Products',
                    'value' => (int) $productTotals->out_of_stock_count,
                    'percent' => $this->percentage((int) $productTotals->out_of_stock_count, $totalProducts),
                    'variant' => 'lime',
                ],
                [
                    'label' => 'Products Without Movement',
                    'value' => (int) $productTotals->without_movement_count,
                    'percent' => $this->percentage((int) $productTotals->without_movement_count, $totalProducts),
                    'variant' => 'lime',
                ],
            ],
            'reconciliation' => [
                'initial_stock' => (int) $productTotals->initial_stock,
                'total_in' => $totalIn,
                'total_out' => $totalOut,
                'final_stock' => (int) $productTotals->final_stock,
            ],
            'has_data' => $hasData,
        ];
    }

    /**
     * @return array{
     *     total_stock: int,
     *     has_stock: bool,
     *     items: list<array{label: string, stock: int, percent: int, color: string}>
     * }
     */
    public function getProductPerformance(): array
    {
        $totalStock = (int) (DB::query()
            ->fromSub(Product::query()->withStock(), 'products_with_stock')
            ->sum('current_stock') ?? 0);

        $topProducts = DB::query()
            ->fromSub(Product::query()->withStock(), 'products_with_stock')
            ->where('current_stock', '>', 0)
            ->orderByDesc('current_stock')
            ->orderBy('code')
            ->limit(5)
            ->get(['id', 'code', 'current_stock'])
            ->sortBy('code')
            ->values();

        $productIds = $topProducts->pluck('id')->all();
        $otherStock = (int) (DB::query()
            ->fromSub(Product::query()->withStock(), 'products_with_stock')
            ->where('current_stock', '>', 0)
            ->whereNotIn('id', $productIds)
            ->sum('current_stock') ?? 0);

        $items = [];

        foreach ($topProducts as $index => $product) {
            $stock = (int) $product->current_stock;
            $items[] = [
                'label' => $product->code,
                'stock' => $stock,
                'percent' => $this->percentage($stock, $totalStock),
                'color' => self::CHART_COLORS[$index],
            ];
        }

        if ($otherStock > 0) {
            $items[] = [
                'label' => 'Lainnya',
                'stock' => $otherStock,
                'percent' => $this->percentage($otherStock, $totalStock),
                'color' => self::CHART_COLORS[5],
            ];
        }

        return [
            'total_stock' => $totalStock,
            'has_stock' => $totalStock > 0 && $items !== [],
            'items' => $items,
        ];
    }

    private function percentage(int $value, int $total): int
    {
        if ($total === 0) {
            return 0;
        }

        return (int) round($value / $total * 100);
    }
}
