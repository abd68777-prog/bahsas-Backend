<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Base data needed in every environment, production included. Every seeder is
 * idempotent, so `db:seed` can be run again safely. Development data lives in
 * DemoSeeder and is never called from here.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UnitSeeder::class,
            CommercialRegisterSeeder::class,
            LocationSeeder::class,
            OwnerSeeder::class,
            SettingsSeeder::class,
        ]);
    }
}
