<?php

namespace Tests\Feature;

use App\Enums\StockStatus;
use App\Enums\TransactionType;
use App\Models\Product;
use App\Services\StockCalculator;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculates_total_in_out_and_current_stock_correctly(): void
    {
        $product = Product::query()->create([
            'code' => 'BRG001',
            'name' => 'Meja Kantor',
            'initial_stock' => 20,
        ]);

        $txService = app(TransactionService::class);
        $txService->record('BRG001', TransactionType::IN, 10);
        $txService->record('BRG001', TransactionType::OUT, 5);
        $txService->record('BRG001', TransactionType::IN, 3);
        $txService->record('BRG001', TransactionType::OUT, 8);

        $calculator = app(StockCalculator::class);
        $result = $calculator->calculateForProduct($product);

        $this->assertSame(13, $result['total_in']);
        $this->assertSame(13, $result['total_out']);
        $this->assertSame(20, $result['current_stock']);
        $this->assertSame(StockStatus::IN_STOCK, $result['status']);
    }

    public function test_status_filters_and_below_threshold_filter_return_exact_products(): void
    {
        Product::query()->create(['code' => 'P00', 'name' => 'Zero', 'initial_stock' => 0]);
        Product::query()->create(['code' => 'P05', 'name' => 'Low', 'initial_stock' => 5]);
        Product::query()->create(['code' => 'P10', 'name' => 'Threshold', 'initial_stock' => 10]);
        Product::query()->create(['code' => 'P25', 'name' => 'High', 'initial_stock' => 25]);

        $calculator = app(StockCalculator::class);

        $inStock = $calculator->getInventoryProducts(StockStatus::IN_STOCK->value)->pluck('code')->all();
        $this->assertSame(['P10', 'P25'], $inStock);

        $lowStock = $calculator->getInventoryProducts(StockStatus::LOW_STOCK->value)->pluck('code')->all();
        $this->assertSame(['P05'], $lowStock);

        $outOfStock = $calculator->getInventoryProducts(StockStatus::OUT_OF_STOCK->value)->pluck('code')->all();
        $this->assertSame(['P00'], $outOfStock);

        $belowThreshold = $calculator->getInventoryProducts('below-threshold')->pluck('code')->all();
        $this->assertSame(['P00', 'P05'], $belowThreshold);
        $this->assertNotContains('P10', $belowThreshold);
    }
}
