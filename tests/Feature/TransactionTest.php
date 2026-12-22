<?php

namespace Tests\Feature;

use App\Enums\StockStatus;
use App\Enums\TransactionType;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\ProductNotFoundException;
use App\Models\Product;
use App\Services\StockCalculator;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_in_increases_stock_and_out_decreases_stock(): void
    {
        $product = Product::query()->create([
            'code' => 'BRG001',
            'name' => 'Meja Kantor',
            'initial_stock' => 10,
        ]);

        $service = app(TransactionService::class);
        $service->record('BRG001', TransactionType::IN, 5);
        $service->record('BRG001', TransactionType::OUT, 3);

        $result = app(StockCalculator::class)->calculateForProduct($product);

        $this->assertSame(12, $result['current_stock']);
        $this->assertDatabaseCount('stock_transactions', 2);
        $this->assertDatabaseCount('rejected_transactions', 0);
    }

    public function test_out_exceeding_stock_is_rejected_and_logged_without_mutating_stock(): void
    {
        $product = Product::query()->create([
            'code' => 'BRG003',
            'name' => 'Lemari Arsip',
            'initial_stock' => 10,
        ]);

        $service = app(TransactionService::class);

        try {
            $service->record('BRG003', TransactionType::OUT, 12);
            $this->fail('Expected InsufficientStockException was not thrown.');
        } catch (InsufficientStockException $e) {
            $this->assertSame('INSUFFICIENT_STOCK', $e->reasonCode);
            $this->assertSame(10, $e->availableStock);
        }

        $this->assertDatabaseCount('stock_transactions', 0);
        $this->assertDatabaseHas('rejected_transactions', [
            'product_code' => 'BRG003',
            'product_id' => $product->id,
            'type' => 'OUT',
            'quantity' => 12,
            'reason_code' => 'INSUFFICIENT_STOCK',
            'available_stock' => 10,
        ]);
    }

    public function test_out_equal_to_stock_succeeds_and_status_becomes_out_of_stock(): void
    {
        $product = Product::query()->create([
            'code' => 'BRG003',
            'name' => 'Lemari Arsip',
            'initial_stock' => 10,
        ]);

        app(TransactionService::class)->record('BRG003', TransactionType::OUT, 10);

        $result = app(StockCalculator::class)->calculateForProduct($product);
        $this->assertSame(0, $result['current_stock']);
        $this->assertSame(StockStatus::OUT_OF_STOCK, $result['status']);
    }

    public function test_unknown_product_code_is_rejected_and_logged_with_null_product_id(): void
    {
        $service = app(TransactionService::class);

        try {
            $service->record('brg999', TransactionType::IN, 5);
            $this->fail('Expected ProductNotFoundException was not thrown.');
        } catch (ProductNotFoundException $e) {
            $this->assertSame('PRODUCT_NOT_FOUND', $e->reasonCode);
        }

        $this->assertDatabaseCount('stock_transactions', 0);
        $this->assertDatabaseHas('rejected_transactions', [
            'product_code' => 'BRG999',
            'product_id' => null,
            'type' => 'IN',
            'quantity' => 5,
            'reason_code' => 'PRODUCT_NOT_FOUND',
        ]);
    }

    public function test_lowercase_and_whitespace_product_code_is_normalized(): void
    {
        $product = Product::query()->create([
            'code' => 'BRG001',
            'name' => 'Meja Kantor',
            'initial_stock' => 10,
        ]);

        $response = $this->post(route('transactions.store'), [
            'product_code' => '  brg001  ',
            'type' => 'IN',
            'quantity' => 4,
        ]);

        $response->assertRedirect(route('inventory.index'));
        $this->assertDatabaseHas('stock_transactions', [
            'product_id' => $product->id,
            'type' => 'IN',
            'quantity' => 4,
        ]);
    }

    public function test_transaction_form_has_confirmation_summary_and_confirmation_assets(): void
    {
        $this->get(route('transactions.create'))
            ->assertOk()
            ->assertSee('data-confirm-type="transaction"', false)
            ->assertSee('data-confirm-title="Save transaction?"', false)
            ->assertSee('data-confirm-button="Yes, save"', false)
            ->assertSee('data-confirm-variant="primary"', false)
            ->assertSee('data-confirm-icon="question"', false)
            ->assertSeeInOrder([
                'https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js',
                'assets/js/form-confirmations.js',
            ], false);
    }

    public function test_invalid_format_inputs_fail_form_validation_and_do_not_create_rejected_logs(): void
    {
        $invalidPayloads = [
            ['product_code' => '', 'type' => 'IN', 'quantity' => 1],
            ['product_code' => 'BRG001', 'type' => 'IN', 'quantity' => 0],
            ['product_code' => 'BRG001', 'type' => 'IN', 'quantity' => -3],
            ['product_code' => 'BRG001', 'type' => 'IN', 'quantity' => 1.5],
            ['product_code' => 'BRG001', 'type' => 'INVALID', 'quantity' => 1],
        ];

        foreach ($invalidPayloads as $payload) {
            $response = $this->post(route('transactions.store'), $payload);
            $response->assertSessionHasErrors();
        }

        $this->assertDatabaseCount('rejected_transactions', 0);
        $this->assertDatabaseCount('stock_transactions', 0);
    }
}
