<?php

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\Product;
use App\Services\TransactionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_displays_seeded_stock_metrics_transactions_and_chart_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get(route('reports.stock'));

        $response->assertOk()
            ->assertSeeTextInOrder([
                'Total Product',
                '3',
                'produk terdaftar',
                'Total Overall Stock',
                '72',
                'unit stok akhir',
                'Low Stock Products',
                '0',
                'Semua produk aman',
            ])
            ->assertSeeTextInOrder([
                'BRG002',
                '+15',
                'BRG002',
                '−8',
                'BRG001',
                '−5',
                'BRG001',
                '+10',
            ])
            ->assertSeeTextInOrder([
                'Product In',
                '25',
                '66%',
                'Product Out',
                '13',
                '34%',
                'Successful Transactions',
                '4',
                '80%',
                'Rejected Transactions',
                '1',
                '20%',
                'Out of Stock Products',
                '0',
                '0%',
                'Products Without Movement',
                '1',
                '33%',
            ])
            ->assertSeeTextInOrder(['Stok Awal', '60', 'Masuk', '25', 'Keluar', '13', 'Stok Akhir', '72'])
            ->assertDontSee('−12')
            ->assertSee('assets/js/dashboard.js');

        $chartData = $this->chartDataFrom($response->getContent());

        $this->assertSame(72, $chartData['total_stock']);
        $this->assertSame(['BRG001', 'BRG002', 'BRG003'], array_column($chartData['items'], 'label'));
        $this->assertSame([25, 37, 10], array_column($chartData['items'], 'stock'));
        $this->assertSame([35, 51, 14], array_column($chartData['items'], 'percent'));
    }

    public function test_report_updates_low_and_out_of_stock_metrics_after_out_transactions(): void
    {
        $this->seed(DatabaseSeeder::class);
        $transactionService = app(TransactionService::class);

        $transactionService->record('BRG003', TransactionType::OUT, 3);

        $this->get(route('reports.stock'))
            ->assertOk()
            ->assertSeeTextInOrder([
                'Total Overall Stock',
                '69',
                'Low Stock Products',
                '1',
                '0 Out of Stock',
            ])
            ->assertSeeTextInOrder(['Stok Awal', '60', 'Masuk', '25', 'Keluar', '16', 'Stok Akhir', '69']);

        $transactionService->record('BRG003', TransactionType::OUT, 7);

        $this->get(route('reports.stock'))
            ->assertOk()
            ->assertSeeTextInOrder([
                'Total Overall Stock',
                '62',
                'Low Stock Products',
                '0',
                '1 Out of Stock',
                'Out of Stock Products',
                '1',
                '33%',
            ])
            ->assertSeeTextInOrder(['Stok Awal', '60', 'Masuk', '25', 'Keluar', '23', 'Stok Akhir', '62']);
    }

    public function test_report_groups_stock_after_the_fifth_product_and_omits_zero_stock_products(): void
    {
        foreach ([60, 50, 40, 30, 20, 10, 0] as $index => $stock) {
            Product::query()->create([
                'code' => sprintf('BRG%03d', $index + 1),
                'name' => 'Product '.($index + 1),
                'initial_stock' => $stock,
            ]);
        }

        $response = $this->get(route('reports.stock'));

        $response->assertOk();
        $chartData = $this->chartDataFrom($response->getContent());

        $this->assertSame(210, $chartData['total_stock']);
        $this->assertSame(
            ['BRG001', 'BRG002', 'BRG003', 'BRG004', 'BRG005', 'Lainnya'],
            array_column($chartData['items'], 'label'),
        );
        $this->assertSame([60, 50, 40, 30, 20, 10], array_column($chartData['items'], 'stock'));
        $this->assertSame([29, 24, 19, 14, 10, 5], array_column($chartData['items'], 'percent'));
        $this->assertCount(6, $chartData['items']);
    }

    public function test_report_renders_empty_states_when_the_database_has_no_products_or_transactions(): void
    {
        $this->get(route('reports.stock'))
            ->assertOk()
            ->assertSee('No transactions recorded yet.')
            ->assertSee('No overview data available.')
            ->assertSee('No available stock to display.')
            ->assertDontSee('product-performance-chart')
            ->assertSeeTextInOrder([
                'Total Product',
                '0',
                'produk terdaftar',
                'Total Overall Stock',
                '0',
                'unit stok akhir',
            ]);
    }

    /**
     * @return array{
     *     total_stock: int,
     *     has_stock: bool,
     *     items: list<array{label: string, stock: int, percent: int, color: string}>
     * }
     */
    private function chartDataFrom(string $html): array
    {
        $matches = [];
        $this->assertSame(
            1,
            preg_match(
                '/<script type="application\/json" id="product-performance-data">(.*?)<\/script>/s',
                $html,
                $matches,
            ),
        );

        return json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
    }
}
