<?php

namespace Database\Factories;

use App\Models\ProductVariant;
use App\Models\SupplyRequest;
use App\Models\SupplyRequestItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplyRequestItem>
 */
class SupplyRequestItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supply_request_id' => SupplyRequest::factory(),
            'variant_id' => ProductVariant::factory(),
            'requested_qty_pieces' => fake()->numberBetween(1, 200),
            'fulfilled_qty_pieces' => 0,
        ];
    }
}
