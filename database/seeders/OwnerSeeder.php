<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * The owner account, the only one created outside POST /v1/users (AC-28).
 * Its email comes from OWNER_EMAIL (config/bahsas.php).
 */
class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('bahsas.owner.email');
        if (! is_string($email) || $email === '') {
            throw new RuntimeException('OWNER_EMAIL is not set in .env; the owner account cannot be seeded.');
        }

        $attributes = [
            'name' => is_string($name = config('bahsas.owner.name')) && $name !== '' ? $name : 'المالك',
            'role' => Role::Owner,
            'status' => UserStatus::Active,
            'location_id' => null,
        ];

        $clerkUserId = config('bahsas.owner.clerk_user_id');
        if (is_string($clerkUserId) && $clerkUserId !== '') {
            $attributes['clerk_user_id'] = $clerkUserId;
        }

        User::query()->updateOrCreate(['email' => $email], $attributes);
    }
}
