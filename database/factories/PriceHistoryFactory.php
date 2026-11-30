<?php

namespace Database\Factories;

use App\Models\PriceHistory;
use App\Models\User;
use App\Models\VariantPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PriceHistory>
 */
class PriceHistoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'variant_price_id' => VariantPrice::factory(),
            'old_price_usd' => fake()->numberBetween(1, 200).'.'.fake()->numerify('##'),
            'new_price_usd' => fake()->numberBetween(1, 200).'.'.fake()->numerify('##'),
            'changed_by' => User::factory()->owner(),
        ];
    }
}
