<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\ExchangeRate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->owner(),
            'action' => 'exchange_rate.create',
            'auditable_type' => 'exchange_rate',
            'auditable_id' => ExchangeRate::factory(),
            'new_values' => ['rate_syp' => '15100.00'],
            'ip_address' => fake()->ipv4(),
        ];
    }
}
