<?php

namespace Database\Factories;

use App\Models\CommercialRegister;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CommercialRegister>
 */
class CommercialRegisterFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => fake()->unique()->numerify('#####'),
            'label' => fake()->words(2, true),
        ];
    }
}
