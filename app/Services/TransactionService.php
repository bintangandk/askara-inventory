<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TransactionType;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\ProductNotFoundException;
use App\Exceptions\TransactionRejectedException;
use App\Models\Product;
use App\Models\RejectedTransaction;
use App\Models\StockTransaction;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    /**
     * Record a stock transaction (IN or OUT) atomically with row locking.
     *
     * @throws TransactionRejectedException
     */
    public function record(string $code, TransactionType $type, int $quantity): StockTransaction
    {
        $normalizedCode = strtoupper(trim($code));

        try {
            return DB::transaction(function () use ($normalizedCode, $type, $quantity): StockTransaction {
                $product = Product::query()
                    ->where('code', $normalizedCode)
                    ->lockForUpdate()
                    ->first();

                if ($product === null) {
                    throw new ProductNotFoundException($normalizedCode);
                }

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
                $availableStock = $product->initial_stock + $totalIn - $totalOut;

                if ($type === TransactionType::OUT && $quantity > $availableStock) {
                    throw new InsufficientStockException($availableStock, $quantity, $product->id);
                }

                return StockTransaction::create([
                    'product_id' => $product->id,
                    'type' => $type,
                    'quantity' => $quantity,
                ]);
            });
        } catch (TransactionRejectedException $exception) {
            RejectedTransaction::create([
                'product_code' => $normalizedCode,
                'product_id' => $exception->productId,
                'type' => $type,
                'quantity' => $quantity,
                'reason_code' => $exception->reasonCode,
                'reason_message' => $exception->getMessage(),
                'available_stock' => $exception->availableStock,
            ]);

            throw $exception;
        }
    }
}
