<?php

namespace Database\Factories;

use App\Models\DistributionSchedule;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DistributionSchedule>
 */
class DistributionScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'weekday' => fake()->unique()->numberBetween(0, 6),
            'location_id' => Location::factory()->shop(),
            'updated_by' => User::factory()->owner(),
        ];
    }
}
