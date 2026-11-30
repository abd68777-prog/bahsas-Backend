<?php

namespace Database\Factories;

use App\Enums\MovementType;
use App\Models\Container;
use App\Models\Location;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => MovementType::ContainerIn,
            'variant_id' => ProductVariant::factory(),
            'location_id' => Location::factory()->warehouse(),
            'qty_pieces' => fake()->numberBetween(1, 500),
            'balance_after' => fn (array $attributes) => $attributes['qty_pieces'],
            'reference_type' => 'container',
            'reference_id' => Container::factory(),
            'negative_approved' => false,
            'user_id' => User::factory()->owner(),
        ];
    }
}
