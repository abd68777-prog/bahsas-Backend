<?php

namespace Database\Factories;

use App\Enums\SupplyRequestStatus;
use App\Models\SupplyRequest;
use App\Models\SupplyRequestStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplyRequestStatusHistory>
 */
class SupplyRequestStatusHistoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supply_request_id' => SupplyRequest::factory(),
            'status' => SupplyRequestStatus::Preparing,
            'user_id' => User::factory()->owner(),
        ];
    }
}
