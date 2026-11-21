<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'method' => PaymentMethod::Tunai,
            'amount_due' => 15000,
            'amount_tendered' => 20000,
            'change_amount' => 5000,
            'reference' => null,
            'received_by' => User::factory(),
            'paid_at' => now(),
        ];
    }
}
