<?php

namespace Database\Factories;

use App\Enums\SupplyRequestStatus;
use App\Models\Location;
use App\Models\SupplyRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplyRequest>
 */
class SupplyRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => fake()->unique()->numberBetween(1, 999999),
            'requesting_location_id' => Location::factory()->shop(),
            'supplying_warehouse_id' => Location::factory()->warehouse(),
            'status' => SupplyRequestStatus::New,
            'created_by' => User::factory()->owner(),
        ];
    }

    public function preparing(): static
    {
        return $this->state([
            'status' => SupplyRequestStatus::Preparing,
        ]);
    }

    public function prepared(): static
    {
        return $this->state([
            'status' => SupplyRequestStatus::Prepared,
        ]);
    }

    public function fulfilled(): static
    {
        return $this->state([
            'status' => SupplyRequestStatus::Fulfilled,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state([
            'status' => SupplyRequestStatus::Cancelled,
        ]);
    }
}
