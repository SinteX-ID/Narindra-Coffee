<?php

namespace Database\Factories;

use App\Models\Shift;
use App\Models\ShiftDenomination;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShiftDenomination>
 */
class ShiftDenominationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shift_id' => Shift::factory(),
            'denomination' => fake()->randomElement([100000, 50000, 20000, 10000, 5000, 2000, 1000]),
            'quantity' => fake()->numberBetween(0, 20),
        ];
    }
}
