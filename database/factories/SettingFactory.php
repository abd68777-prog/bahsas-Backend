<?php

namespace Database\Factories;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Setting>
 */
class SettingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_name' => 'مجموعة بحصاص',
            'tax_no' => fake()->numerify('######'),
            'financial_no' => fake()->numerify('######'),
            'whatsapp_number' => fake()->numerify('09########'),
            'contact_email' => fake()->safeEmail(),
        ];
    }
}
