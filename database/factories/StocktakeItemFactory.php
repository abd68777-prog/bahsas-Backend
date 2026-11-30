<?php

namespace Database\Factories;

use App\Models\ProductVariant;
use App\Models\Stocktake;
use App\Models\StocktakeItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StocktakeItem>
 */
class StocktakeItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stocktake_id' => Stocktake::factory(),
            'variant_id' => ProductVariant::factory(),
            'counted_packages' => fake()->numberBetween(0, 20),
            'counted_loose' => fake()->numberBetween(0, 11),
            'counted_qty_pieces' => fn (array $attributes) => $attributes['counted_packages'] * 12 + $attributes['counted_loose'],
        ];
    }
}
