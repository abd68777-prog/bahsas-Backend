<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\ScheduleException;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleException>
 */
class ScheduleExceptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => fake()->unique()->dateTimeBetween('+1 day', '+1 year')->format('Y-m-d'),
            'location_id' => Location::factory()->shop(),
            'created_by' => User::factory()->owner(),
        ];
    }
}
