<?php

namespace Tests\Unit;

use App\Enums\StockStatus;
use Tests\TestCase;

class StockStatusTest extends TestCase
{
    public function test_from_stock_returns_expected_status_for_boundaries(): void
    {
        $this->assertSame(StockStatus::OUT_OF_STOCK, StockStatus::fromStock(0));
        $this->assertSame(StockStatus::LOW_STOCK, StockStatus::fromStock(1));
        $this->assertSame(StockStatus::LOW_STOCK, StockStatus::fromStock(9));
        $this->assertSame(StockStatus::IN_STOCK, StockStatus::fromStock(10));
        $this->assertSame(StockStatus::IN_STOCK, StockStatus::fromStock(37));
    }
}
