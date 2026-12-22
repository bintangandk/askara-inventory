<?php

declare(strict_types=1);

namespace App\Enums;

enum StockStatus: string
{
    case IN_STOCK = 'in-stock';
    case LOW_STOCK = 'low-stock';
    case OUT_OF_STOCK = 'out-of-stock';

    public function label(): string
    {
        return match ($this) {
            self::IN_STOCK => 'In Stock',
            self::LOW_STOCK => 'Low Stock',
            self::OUT_OF_STOCK => 'Out of Stock',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::IN_STOCK => 'badge-table success',
            self::LOW_STOCK => 'badge-table pending',
            self::OUT_OF_STOCK => 'badge-table failed',
        };
    }

    public static function fromStock(int $stock): self
    {
        $threshold = (int) config('inventory.low_stock_threshold', 10);

        if ($stock <= 0) {
            return self::OUT_OF_STOCK;
        }

        if ($stock < $threshold) {
            return self::LOW_STOCK;
        }

        return self::IN_STOCK;
    }
}
