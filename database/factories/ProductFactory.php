<?php

namespace Database\Factories;

use App\Enums\PricingStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => fake()->words(2, true),
            'internal_code' => fake()->unique()->bothify('P-#####'),
            'origin' => 'الصين',
            'pricing_unit_id' => Unit::factory()->package(),
            'pricing_status' => PricingStatus::Pending,
            'is_archived' => false,
            'search_text' => fn (array $attributes) => $attributes['name'],
            'created_by' => User::factory()->owner(),
        ];
    }

    public function pending(): static
    {
        return $this->state([
            'pricing_status' => PricingStatus::Pending,
        ]);
    }

    public function priced(): static
    {
        return $this->state([
            'pricing_status' => PricingStatus::Priced,
        ]);
    }

    public function archived(): static
    {
        return $this->state([
            'is_archived' => true,
        ]);
    }
}
