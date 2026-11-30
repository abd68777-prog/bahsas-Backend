<?php

namespace Database\Factories;

use App\Models\Container;
use App\Models\ContainerItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContainerItem>
 */
class ContainerItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'container_id' => Container::factory(),
            'variant_id' => ProductVariant::factory(),
            'packages' => fake()->numberBetween(1, 50),
            'loose_pieces' => fake()->numberBetween(0, 11),
            'qty_pieces' => fn (array $attributes) => $attributes['packages'] * 12 + $attributes['loose_pieces'],
            'created_by' => User::factory()->owner(),
        ];
    }
}
