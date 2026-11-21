<?php

namespace Database\Factories;

use App\Enums\ShiftStatus;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shift>
 */
class ShiftFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cashier_id' => User::factory(),
            'business_date' => fake()->date(),
            'opened_at' => now(),
            'opening_cash' => 100000,
            'closed_at' => null,
            'expected_cash' => null,
            'counted_cash' => null,
            'variance' => null,
            'variance_note' => null,
            'status' => ShiftStatus::Open,
        ];
    }
}
