<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'name_snapshot' => fake()->words(2, true),
            'price_snapshot' => 15000,
            'quantity' => 1,
            'note' => null,
            'line_total' => 15000,
        ];
    }
}
