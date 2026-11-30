<?php

namespace Database\Factories;

use App\Models\ProductVariant;
use App\Models\Transfer;
use App\Models\TransferItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransferItem>
 */
class TransferItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'transfer_id' => Transfer::factory(),
            'variant_id' => ProductVariant::factory(),
            'qty_pieces' => fake()->numberBetween(1, 200),
            'wholesale_price_usd' => fake()->numberBetween(1, 200).'.'.fake()->numerify('##'),
        ];
    }
}
