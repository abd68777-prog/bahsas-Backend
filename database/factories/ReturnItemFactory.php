<?php

namespace Database\Factories;

use App\Models\InvoiceItem;
use App\Models\ReturnItem;
use App\Models\SalesReturn;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReturnItem>
 */
class ReturnItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'return_id' => SalesReturn::factory(),
            'invoice_item_id' => InvoiceItem::factory(),
            'quantity' => 1,
            'qty_pieces' => 12,
            'unit_refund_price' => '10.00',
            'line_total' => '10.00',
        ];
    }
}
