<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'variant_id' => ProductVariant::factory(),
            'product_unit_id' => ProductUnit::factory(),
            'quantity' => fake()->numberBetween(1, 10),
            'pieces_per_unit' => 12,
            'unit_price_usd' => fake()->numberBetween(1, 200).'.'.fake()->numerify('##'),
        ];
    }
}
