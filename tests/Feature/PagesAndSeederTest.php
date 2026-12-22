<?php

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\Product;
use App\Services\TransactionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_produces_expected_stocks_and_single_rejected_transaction(): void
    {
        $this->seed(DatabaseSeeder::class);

        $products = Product::withStock()->orderBy('code')->get()->keyBy('code');

        $this->assertSame(25, $products['BRG001']->current_stock);
        $this->assertSame(37, $products['BRG002']->current_stock);
        $this->assertSame(10, $products['BRG003']->current_stock);

        $this->assertDatabaseCount('rejected_transactions', 1);
        $this->assertDatabaseHas('rejected_transactions', [
            'product_code' => 'BRG003',
            'type' => 'OUT',
            'quantity' => 12,
            'reason_code' => 'INSUFFICIENT_STOCK',
        ]);
    }

    public function test_inventory_displays_real_stock_and_status_without_summary_cards_and_filters(): void
    {
        Product::query()->create(['code' => 'BRG001', 'name' => 'Meja Kantor', 'initial_stock' => 22]);
        Product::query()->create(['code' => 'BRG002', 'name' => 'Kursi Kecil', 'initial_stock' => 8]);
        Product::query()->create(['code' => 'BRG003', 'name' => 'Lemari Habis', 'initial_stock' => 0]);

        $transactionService = app(TransactionService::class);
        $transactionService->record('BRG001', TransactionType::IN, 3);
        $transactionService->record('BRG002', TransactionType::OUT, 3);

        $this->get(route('inventory.index'))
            ->assertOk()
            ->assertSeeTextInOrder([
                'Meja Kantor',
                '25',
                'In Stock',
                'Kursi Kecil',
                '5',
                'Low Stock',
                'Lemari Habis',
                '0',
                'Out of Stock',
            ])
            ->assertDontSee('card-stat')
            ->assertDontSee('Total Overall Stock')
            ->assertDontSee('assets/js/dashboard.js');

        $this->get(route('inventory.index', ['status' => 'low-stock']))
            ->assertOk()
            ->assertSee('Kursi Kecil')
            ->assertDontSee('Meja Kantor')
            ->assertDontSee('Lemari Habis');

        $this->get(route('inventory.index', ['status' => 'out-of-stock']))
            ->assertOk()
            ->assertSee('Lemari Habis')
            ->assertDontSee('Kursi Kecil');

        $this->get(route('inventory.index', ['status' => 'below-threshold']))
            ->assertOk()
            ->assertSee('Kursi Kecil')
            ->assertSee('Lemari Habis')
            ->assertDontSee('Meja Kantor');
    }

    public function test_transaction_history_page_displays_success_and_rejected_with_filters(): void
    {
        Product::query()->create(['code' => 'BRG001', 'name' => 'Meja Kantor', 'initial_stock' => 10]);

        $service = app(TransactionService::class);
        $service->record('BRG001', TransactionType::IN, 5);

        try {
            $service->record('BRG999', TransactionType::OUT, 2);
        } catch (\Throwable) {
            // Expected rejection
        }

        $this->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('BRG001')
            ->assertSee('BRG999')
            ->assertSee('Approved')
            ->assertSee('Rejected');

        $this->get(route('transactions.index', ['status' => 'success']))
            ->assertOk()
            ->assertSee('BRG001')
            ->assertDontSee('BRG999');

        $this->get(route('transactions.index', ['status' => 'rejected']))
            ->assertOk()
            ->assertSee('BRG999')
            ->assertDontSee('BRG001');
    }
}
