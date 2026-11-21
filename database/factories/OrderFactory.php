<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Order;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shift_id' => Shift::factory(),
            'business_date' => fake()->date(),
            'order_no' => null,
            'order_type' => OrderType::DineIn,
            'table_label' => null,
            'customer_name' => null,
            'note' => null,
            'status' => OrderStatus::MenungguBayar,
            'subtotal' => 0,
            'total' => 0,
            'created_by' => User::factory(),
            'paid_at' => null,
            'queued_at' => null,
            'started_at' => null,
            'done_at' => null,
            'cancelled_at' => null,
            'cancelled_by' => null,
            'cancel_reason' => null,
            'client_token' => Str::uuid()->toString(),
        ];
    }
}
