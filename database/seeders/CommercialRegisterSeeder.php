<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Commercial registers at launch — IVF-02 (seed block of bahsas-schema-v1.0.sql). */
class CommercialRegisterSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('commercial_registers')->upsert([
            ['number' => '69375', 'label' => 'مناخلية 1'],
            ['number' => '94539', 'label' => 'مناخلية 2 و3'],
            ['number' => '85366', 'label' => 'زقاق الجن'],
        ], ['number'], ['label']);
    }
}
