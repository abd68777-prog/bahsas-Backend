<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'clerk_user_id' => 'user_'.Str::random(27),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('09########'),
            'role' => Role::Admin,
            'status' => UserStatus::Active,
        ];
    }

    public function owner(): static
    {
        return $this->state(['role' => Role::Owner, 'location_id' => null]);
    }

    public function admin(): static
    {
        return $this->state(['role' => Role::Admin, 'location_id' => null]);
    }

    public function warehouseManager(?Location $warehouse = null): static
    {
        return $this->state(['role' => Role::WarehouseManager, 'location_id' => $warehouse ?? Location::factory()->warehouse()]);
    }

    public function warehouseWorker(?Location $warehouse = null): static
    {
        return $this->state(['role' => Role::WarehouseWorker, 'location_id' => $warehouse ?? Location::factory()->warehouse()]);
    }

    public function shopOwner(?Location $shop = null): static
    {
        return $this->state(['role' => Role::ShopOwner, 'location_id' => $shop ?? Location::factory()->shop()]);
    }

    public function salesRep(): static
    {
        return $this->state(['role' => Role::SalesRep, 'location_id' => null]);
    }

    public function customer(): static
    {
        return $this->state(['role' => Role::Customer, 'location_id' => null]);
    }

    /** USR-02 */
    public function suspended(): static
    {
        return $this->state(['status' => UserStatus::Suspended]);
    }
}
