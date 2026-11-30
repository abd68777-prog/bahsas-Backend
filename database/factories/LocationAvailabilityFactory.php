<?php

namespace Database\Factories;

use App\Enums\LocationAvailabilityStatus;
use App\Models\Location;
use App\Models\LocationAvailability;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LocationAvailability>
 */
class LocationAvailabilityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'location_id' => Location::factory()->shop(),
            'status' => LocationAvailabilityStatus::Unavailable,
            'starts_at' => now(),
            'ends_at' => now()->addDays(3),
            'reason' => fake()->sentence(),
            'created_by' => User::factory()->owner(),
        ];
    }
}
