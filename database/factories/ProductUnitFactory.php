<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductUnit>
 */
class ProductUnitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'unit_id' => Unit::factory(),
            'pieces_per_unit' => fake()->randomElement([1, 6, 12, 24, 36]),
            'is_sellable' => true,
        ];
    }

    public function locked(): static
    {
        return $this->state([
            'locked_at' => now(),
        ]);
    }
}
