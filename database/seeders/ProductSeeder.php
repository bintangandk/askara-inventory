<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed the initial furniture products.
     */
    public function run(): void
    {
        $products = [
            [
                'code' => 'BRG001',
                'name' => 'Meja Kantor',
                'initial_stock' => 20,
                'photo_path' => null,
            ],
            [
                'code' => 'BRG002',
                'name' => 'Kursi Kantor',
                'initial_stock' => 30,
                'photo_path' => null,
            ],
            [
                'code' => 'BRG003',
                'name' => 'Lemari Arsip',
                'initial_stock' => 10,
                'photo_path' => null,
            ],
        ];

        foreach ($products as $product) {
            Product::query()->create($product);
        }
    }
}
