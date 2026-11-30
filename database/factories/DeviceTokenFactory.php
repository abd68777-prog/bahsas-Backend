<?php

namespace Database\Factories;

use App\Enums\Platform;
use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DeviceToken>
 */
class DeviceTokenFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->customer(),
            'token' => Str::random(152),
            'platform' => Platform::Android,
            'last_seen_at' => now(),
        ];
    }
}
