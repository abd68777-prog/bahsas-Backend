<?php

namespace Database\Factories;

use App\Models\DisplayCollection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DisplayCollection>
 */
class DisplayCollectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'is_active' => true,
        ];
    }
}
