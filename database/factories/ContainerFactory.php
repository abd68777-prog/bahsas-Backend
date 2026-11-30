<?php

namespace Database\Factories;

use App\Enums\ContainerStatus;
use App\Models\Container;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Container>
 */
class ContainerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => fake()->bothify('CNT-####'),
            'arrival_date' => fake()->date(),
            'warehouse_id' => Location::factory()->warehouse(),
            'status' => ContainerStatus::Draft,
            'created_by' => User::factory()->owner(),
        ];
    }

    public function confirmed(): static
    {
        return $this->state([
            'status' => ContainerStatus::Confirmed,
            'confirmed_by' => User::factory()->owner(),
            'confirmed_at' => now(),
        ]);
    }
}
