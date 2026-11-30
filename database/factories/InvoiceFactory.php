<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'location_id' => Location::factory()->shop(),
            'year' => 2026,
            'sequence' => fake()->unique()->numberBetween(1, 99999),
            'number' => fn (array $attributes) => sprintf('%02d%05d', $attributes['year'] % 100, $attributes['sequence']),
            'currency' => Currency::Usd,
            'exchange_rate' => '15100.00',
            'commercial_register_no' => '94539',
            'subtotal' => '170.00',
            'net_total' => '170.00',
            'net_total_syp' => '2567000',
            'payment_status' => PaymentStatus::PendingPosting,
            'is_cancelled' => false,
            'negative_stock_approved' => false,
            'issued_by' => User::factory()->owner(),
            'issued_at' => now(),
        ];
    }

    public function syp(): static
    {
        return $this->state([
            'currency' => Currency::Syp,
            'subtotal' => '2567000.00',
            'net_total' => '2567000.00',
            'net_total_syp' => null,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state([
            'is_cancelled' => true,
            'cancel_reason' => fake()->sentence(),
            'cancelled_by' => User::factory()->owner(),
            'cancelled_at' => now(),
        ]);
    }
}
