<?php

namespace Database\Factories;

use App\Enums\InvoiceRevisionAction;
use App\Models\Invoice;
use App\Models\InvoiceRevision;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceRevision>
 */
class InvoiceRevisionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'action' => InvoiceRevisionAction::Edit,
            'old_snapshot' => ['net_total' => '170.00'],
            'new_snapshot' => ['net_total' => '160.00'],
            'reason' => fake()->sentence(),
            'user_id' => User::factory()->owner(),
        ];
    }
}
