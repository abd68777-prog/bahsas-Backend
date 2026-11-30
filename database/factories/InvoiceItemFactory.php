<?php

namespace Database\Factories;

use App\Enums\InvoiceLineType;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceItem>
 */
class InvoiceItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'line_type' => InvoiceLineType::Item,
            'variant_id' => ProductVariant::factory(),
            'product_unit_id' => ProductUnit::factory(),
            'description' => fake()->words(2, true),
            'variant_name' => 'M',
            'unit_name' => 'دزينة',
            'origin' => 'الصين',
            'pieces_per_unit' => 12,
            'quantity' => 2,
            'wholesale_price' => '10.00',
            'markup_value' => '0.00',
            'final_unit_price' => '10.00',
            'line_discount_value' => '0.00',
            'line_total' => '20.00',
        ];
    }

    public function discountNote(): static
    {
        return $this->state([
            'line_type' => InvoiceLineType::DiscountNote,
            'variant_id' => null,
            'product_unit_id' => null,
            'description' => 'حسم على المثقب',
            'variant_name' => null,
            'unit_name' => null,
            'origin' => null,
            'pieces_per_unit' => null,
            'quantity' => null,
            'wholesale_price' => null,
            'final_unit_price' => null,
            'line_total' => '-5.00',
        ]);
    }
}
