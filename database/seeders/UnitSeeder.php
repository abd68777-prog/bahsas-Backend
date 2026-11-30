<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Packaging units at launch — UNT-09 (seed block of bahsas-schema-v1.0.sql). */
class UnitSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('units')->upsert([
            ['name' => 'قطعة', 'is_package' => false, 'sort_order' => 1],
            ['name' => 'علبة', 'is_package' => false, 'sort_order' => 2],
            ['name' => 'دزينة', 'is_package' => false, 'sort_order' => 3],
            ['name' => 'طرد', 'is_package' => true, 'sort_order' => 4],
        ], ['name'], ['is_package', 'sort_order']);
    }
}
