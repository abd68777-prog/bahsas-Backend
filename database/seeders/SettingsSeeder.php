<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The single settings row (USR-06, IVF-04). Tax and financial numbers stay
 * empty: the «00000» in the section 13 invoice model is a placeholder, and
 * the owner enters the real numbers from the settings screen.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        if (Setting::query()->exists()) {
            return;
        }

        Setting::query()->create([
            'company_name' => 'مجموعة بحصاص التجارية',
            'updated_by' => User::query()->where('role', Role::Owner)->value('id'),
        ]);
    }
}
