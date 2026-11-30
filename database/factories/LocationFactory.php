<?php

namespace Database\Factories;

use App\Enums\LocationType;
use App\Models\CommercialRegister;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => LocationType::Shop,
            'name' => fake()->unique()->city(),
            'address' => fake()->streetAddress(),
            'phones' => fake()->numerify('011#######'),
            'latitude' => '33.5'.fake()->numerify('######'),
            'longitude' => '36.2'.fake()->numerify('######'),
            'commercial_register_id' => CommercialRegister::factory(),
            'is_active' => true,
        ];
    }

    public function shop(): static
    {
        return $this->state([
            'type' => LocationType::Shop,
        ]);
    }

    public function warehouse(): static
    {
        return $this->state([
            'type' => LocationType::Warehouse,
            'commercial_register_id' => null,
            'supplying_warehouse_id' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state([
            'is_active' => false,
        ]);
    }
}
