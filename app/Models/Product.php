<?php

namespace App\Models;

use App\Enums\StockStatus;
use App\Enums\TransactionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'initial_stock',
        'photo_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'initial_stock' => 'integer',
            'total_in' => 'integer',
            'total_out' => 'integer',
            'current_stock' => 'integer',
        ];
    }

    /**
     * @return HasMany<StockTransaction, $this>
     */
    public function stockTransactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }

    /**
     * @return HasMany<RejectedTransaction, $this>
     */
    public function rejectedTransactions(): HasMany
    {
        return $this->hasMany(RejectedTransaction::class);
    }

    /**
     * Scope to include aggregated total_in, total_out, and current_stock in a single SQL query.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeWithStock(Builder $query): Builder
    {
        $subquery = StockTransaction::query()
            ->select('product_id')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as total_in',
                [TransactionType::IN->value],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as total_out',
                [TransactionType::OUT->value],
            )
            ->groupBy('product_id');

        return $query
            ->leftJoinSub($subquery, 'tx_summary', 'products.id', '=', 'tx_summary.product_id')
            ->select('products.*')
            ->selectRaw('CAST(COALESCE(tx_summary.total_in, 0) AS SIGNED) as total_in')
            ->selectRaw('CAST(COALESCE(tx_summary.total_out, 0) AS SIGNED) as total_out')
            ->selectRaw(
                'CAST((CAST(products.initial_stock AS SIGNED) + COALESCE(tx_summary.total_in, 0) - '
                    .'COALESCE(tx_summary.total_out, 0)) AS SIGNED) as current_stock',
            );
    }

    /**
     * Scope to filter products by stock status in SQL (requires scopeWithStock).
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeFilterByStockStatus(Builder $query, ?string $status): Builder
    {
        if ($status === null || $status === '') {
            return $query;
        }

        $threshold = (int) config('inventory.low_stock_threshold', 10);
        $stockExpr = '(CAST(products.initial_stock AS SIGNED) + COALESCE(tx_summary.total_in, 0) - '
            .'COALESCE(tx_summary.total_out, 0))';

        return match ($status) {
            StockStatus::IN_STOCK->value => $query->whereRaw("{$stockExpr} >= ?", [$threshold]),
            StockStatus::LOW_STOCK->value => $query->whereRaw("{$stockExpr} >= 1 AND {$stockExpr} < ?", [$threshold]),
            StockStatus::OUT_OF_STOCK->value => $query->whereRaw("{$stockExpr} <= 0"),
            'below-threshold' => $query->whereRaw("{$stockExpr} < ?", [$threshold]),
            default => $query,
        };
    }

    /**
     * @return Attribute<?string, never>
     */
    protected function photoUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if ($this->photo_path === null || $this->photo_path === '') {
                return null;
            }

            return Storage::disk('public')->url($this->photo_path);
        });
    }

    /**
     * @return Attribute<StockStatus, never>
     */
    protected function stockStatus(): Attribute
    {
        return Attribute::get(function (): StockStatus {
            $stock = (int) ($this->attributes['current_stock'] ?? $this->initial_stock);

            return StockStatus::fromStock($stock);
        });
    }
}
