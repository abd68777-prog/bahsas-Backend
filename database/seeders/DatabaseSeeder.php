<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UnitSeeder::class,
            CommercialRegisterSeeder::class,
            // Pending data from the requirements document (section 13):
            // the four shops, the central warehouse, the owner account, the settings row.
        ]);
    }
}
