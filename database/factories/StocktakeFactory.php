<?php

namespace Database\Factories;

use App\Enums\StocktakeScope;
use App\Enums\StocktakeSource;
use App\Enums\StocktakeStatus;
use App\Models\Location;
use App\Models\Stocktake;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stocktake>
 */
class StocktakeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'location_id' => Location::factory()->shop(),
            'scope' => StocktakeScope::Full,
            'source' => StocktakeSource::Manual,
            'status' => StocktakeStatus::Draft,
            'created_by' => User::factory()->owner(),
        ];
    }

    public function confirmed(): static
    {
        return $this->state([
            'status' => StocktakeStatus::Confirmed,
            'confirmed_by' => User::factory()->owner(),
            'confirmed_at' => now(),
        ]);
    }
}
