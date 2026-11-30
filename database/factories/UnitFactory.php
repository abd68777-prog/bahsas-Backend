<?php

namespace Database\Factories;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->lexify('unit-????'),
            'is_package' => false,
        ];
    }

    public function package(): static
    {
        return $this->state([
            'is_package' => true,
        ]);
    }
}
