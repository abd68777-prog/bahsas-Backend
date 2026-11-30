<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'name' => fake()->randomElement(['S', 'M', 'L', 'XL']),
            'internal_code' => fake()->unique()->bothify('V-#####'),
            'cost_price_usd' => fake()->numberBetween(1, 200).'.'.fake()->numerify('##'),
            'default_min_qty' => fake()->numberBetween(0, 50),
            'is_archived' => false,
        ];
    }
}
