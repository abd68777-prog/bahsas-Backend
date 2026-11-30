<?php

namespace Database\Factories;

use App\Enums\AdjustmentType;
use App\Enums\BulkPriceScope;
use App\Models\BulkPriceChange;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BulkPriceChange>
 */
class BulkPriceChangeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'scope' => BulkPriceScope::Category,
            'category_id' => Category::factory(),
            'mode' => AdjustmentType::Percent,
            'value' => '10.00',
            'created_by' => User::factory()->owner(),
        ];
    }
}
