<?php

namespace Database\Factories;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => null,
            'action' => fake()->randomElement([
                'login_failed',
                'price_changed',
                'user_changed',
                'setting_changed',
                'cancelled',
                'reprinted',
                'closed',
            ]),
            'entity_type' => null,
            'entity_id' => null,
            'meta' => null,
            'ip' => null,
        ];
    }
}
