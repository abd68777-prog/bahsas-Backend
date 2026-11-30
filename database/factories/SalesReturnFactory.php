<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Models\Invoice;
use App\Models\SalesReturn;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalesReturn>
 */
class SalesReturnFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => fake()->unique()->numberBetween(1, 999999),
            'invoice_id' => Invoice::factory(),
            'location_id' => fn (array $attributes) => Invoice::query()->whereKey($attributes['invoice_id'])->value('location_id'),
            'currency' => Currency::Usd,
            'total_amount' => '20.00',
            'reason' => fake()->sentence(),
            'created_by' => User::factory()->owner(),
        ];
    }
}
