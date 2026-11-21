<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $categories = Category::query()->pluck('id', 'name');

        $products = [
            ['MAK-001', 'Nasi Goreng', 15000, 'Makanan'],
            ['MAK-002', 'Mix Plater', 15000, 'Makanan'],
            ['MAK-003', 'Kentang Goreng', 10000, 'Makanan'],
            ['DES-001', 'Butterscotch', 17000, 'Dessert'],
            ['KOP-001', 'Coffee Latte', 15000, 'Kopi'],
            ['KOP-002', 'Americano', 10000, 'Kopi'],
            ['KOP-003', 'Hazelnut', 15000, 'Kopi'],
            ['KOP-004', 'Caramelo', 15000, 'Kopi'],
            ['KOP-005', 'Cappuccino', 15000, 'Kopi'],
        ];

        foreach ($products as $index => [$code, $name, $price, $category]) {
            Product::query()->updateOrCreate(
                ['code' => $code],
                [
                    'category_id' => $categories[$category],
                    'name' => $name,
                    'price' => $price,
                    'is_active' => true,
                    'is_sold_out' => false,
                    'sort_order' => $index + 1,
                ],
            );
        }
    }
}
