<?php

namespace Database\Factories;

use App\Enums\TransferStatus;
use App\Models\Location;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transfer>
 */
class TransferFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => fake()->unique()->numberBetween(1, 999999),
            'source_location_id' => Location::factory()->warehouse(),
            'destination_location_id' => Location::factory()->shop(),
            'status' => TransferStatus::Confirmed,
            'created_by' => User::factory()->owner(),
        ];
    }

    public function cancelled(): static
    {
        return $this->state([
            'status' => TransferStatus::Cancelled,
            'cancelled_by' => User::factory()->owner(),
            'cancelled_at' => now(),
            'cancel_reason' => fake()->sentence(),
        ]);
    }
}
