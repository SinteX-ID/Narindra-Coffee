<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => fake()->unique()->words(2, true),
            'code' => null,
            'price' => fake()->numberBetween(5000, 50000),
            'image_path' => null,
            'is_active' => true,
            'is_sold_out' => false,
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }
}
