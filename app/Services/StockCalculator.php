<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\StockStatus;
use App\Enums\TransactionType;
use App\Models\Product;
use App\Models\RejectedTransaction;
use App\Models\StockTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class StockCalculator
{
    /**
     * Calculate total IN, total OUT, current stock, and status for a single product.
     *
     * @return array{total_in: int, total_out: int, current_stock: int, status: StockStatus}
     */
    public function calculateForProduct(Product $product): array
    {
        $totals = StockTransaction::query()
            ->where('product_id', $product->id)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as total_in',
                [TransactionType::IN->value],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as total_out',
                [TransactionType::OUT->value],
            )
            ->first();

        $totalIn = (int) ($totals?->total_in ?? 0);
        $totalOut = (int) ($totals?->total_out ?? 0);
        $currentStock = $product->initial_stock + $totalIn - $totalOut;

        return [
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'current_stock' => $currentStock,
            'status' => StockStatus::fromStock($currentStock),
        ];
    }

    /**
     * Get paginated products with computed stock and optional status/search filters.
     *
     * @return LengthAwarePaginator<int, Product>
     */
    public function getInventoryProducts(
        ?string $status = null,
        ?string $search = null,
        int $perPage = 10,
    ): LengthAwarePaginator {
        $query = Product::query()
            ->withStock()
            ->filterByStockStatus($status);

        if ($search !== null && trim($search) !== '') {
            $term = '%'.trim($search).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('products.code', 'like', $term)
                    ->orWhere('products.name', 'like', $term);
            });
        }

        return $query->orderBy('products.code')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Get summary counts for the inventory dashboard cards in SQL.
     *
     * @return array{total_products: int, low_stock_count: int, out_of_stock_count: int, rejected_count: int}
     */
    public function getInventorySummary(): array
    {
        $threshold = (int) config('inventory.low_stock_threshold', 10);

        $subquery = Product::query()->withStock();

        $counts = DB::query()
            ->fromSub($subquery, 'stock_view')
            ->selectRaw('COUNT(*) as total_products')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN current_stock >= 1 AND current_stock < ?'
                    .' THEN 1 ELSE 0 END), 0) as low_stock_count',
                [$threshold],
            )
            ->selectRaw('COALESCE(SUM(CASE WHEN current_stock <= 0 THEN 1 ELSE 0 END), 0) as out_of_stock_count')
            ->first();

        return [
            'total_products' => (int) ($counts?->total_products ?? 0),
            'low_stock_count' => (int) ($counts?->low_stock_count ?? 0),
            'out_of_stock_count' => (int) ($counts?->out_of_stock_count ?? 0),
            'rejected_count' => RejectedTransaction::query()->count(),
        ];
    }

    /**
     * Get unified transaction history (approved + rejected) via UNION ALL.
     */
    public function getTransactionHistory(?string $status = null, int $perPage = 15): LengthAwarePaginator
    {
        $approvedQuery = DB::table('stock_transactions')
            ->join('products', 'stock_transactions.product_id', '=', 'products.id')
            ->select([
                'stock_transactions.id',
                'products.code as product_code',
                'products.name as product_name',
                'stock_transactions.type',
                'stock_transactions.quantity',
                DB::raw("'success' as result_status"),
                DB::raw('NULL as reason_message'),
                'stock_transactions.created_at',
                DB::raw('1 as sort_priority'),
            ]);

        $rejectedQuery = DB::table('rejected_transactions')
            ->leftJoin('products', 'rejected_transactions.product_id', '=', 'products.id')
            ->select([
                'rejected_transactions.id',
                'rejected_transactions.product_code',
                DB::raw("COALESCE(products.name, '-') as product_name"),
                'rejected_transactions.type',
                'rejected_transactions.quantity',
                DB::raw("'rejected' as result_status"),
                'rejected_transactions.reason_message',
                'rejected_transactions.created_at',
                DB::raw('0 as sort_priority'),
            ]);

        $unionQuery = $approvedQuery->unionAll($rejectedQuery);

        $query = DB::query()->fromSub($unionQuery, 'history');

        if ($status === 'success' || $status === 'rejected') {
            $query->where('result_status', $status);
        }

        return $query
            ->orderByDesc('created_at')
            ->orderBy('sort_priority')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
