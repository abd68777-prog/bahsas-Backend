<?php

namespace Database\Factories;

use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\VariantPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VariantPrice>
 */
class VariantPriceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'variant_id' => ProductVariant::factory(),
            'product_unit_id' => ProductUnit::factory(),
            'price_usd' => fake()->numberBetween(1, 200).'.'.fake()->numerify('##'),
            'is_override' => false,
            'updated_by' => User::factory()->owner(),
        ];
    }
}
