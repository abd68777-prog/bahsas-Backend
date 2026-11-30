<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\ProductVariant;
use App\Models\StockBalance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockBalance>
 */
class StockBalanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'variant_id' => ProductVariant::factory(),
            'location_id' => Location::factory()->shop(),
            'qty_pieces' => fake()->numberBetween(0, 500),
            'min_qty' => fake()->numberBetween(0, 50),
        ];
    }
}
