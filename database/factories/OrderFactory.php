<?php

namespace Database\Factories;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Models\Location;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => fake()->unique()->numberBetween(1, 999999),
            'source' => OrderSource::Customer,
            'customer_user_id' => User::factory()->customer(),
            'location_id' => Location::factory()->shop(),
            'status' => OrderStatus::AwaitingPreparation,
        ];
    }

    public function fromSalesRep(): static
    {
        return $this->state([
            'source' => OrderSource::SalesRep,
            'customer_user_id' => null,
            'sales_rep_id' => User::factory()->salesRep(),
            'client_uuid' => fake()->uuid(),
            'customer_name' => fake()->name(),
            'customer_phone' => fake()->numerify('09########'),
            'device_created_at' => now(),
            'synced_at' => now(),
        ]);
    }

    public function awaitingDistribution(): static
    {
        return $this->state([
            'location_id' => null,
            'status' => OrderStatus::AwaitingDistribution,
        ]);
    }
}
