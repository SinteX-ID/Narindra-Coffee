<?php

namespace Database\Factories;

use App\Models\OrderCounter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderCounter>
 */
class OrderCounterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_date' => fake()->unique()->date(),
            'last_no' => 0,
        ];
    }
}
