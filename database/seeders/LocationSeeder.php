<?php

namespace Database\Seeders;

use App\Enums\LocationType;
use App\Models\CommercialRegister;
use App\Models\Location;
use Illuminate\Database\Seeder;

/**
 * The central warehouse and the four shops with their addresses, phones and
 * commercial registers from section 13 of the requirements document
 * (LOC-02, IVF-02). Each shop is supplied by the central warehouse by default.
 * Coordinates are not in the document; the owner enters them from the dashboard.
 */
class LocationSeeder extends Seeder
{
    public const CENTRAL_WAREHOUSE = 'المستودع المركزي';

    /** @var list<array{name: string, address: string, phones: string, register: string}> */
    public const SHOPS = [
        ['name' => 'مناخلية 1', 'address' => 'دخلة الحاصل', 'phones' => '2246386 · 2249105', 'register' => '69375'],
        ['name' => 'مناخلية 2', 'address' => 'جانب جامع المعلق', 'phones' => '2218753', 'register' => '94539'],
        ['name' => 'مناخلية 3', 'address' => 'مقابل جامع المعلق', 'phones' => '2218139', 'register' => '94539'],
        ['name' => 'زقاق الجن', 'address' => 'مقابل حديقة الطلائع', 'phones' => '2224456 · 2235864', 'register' => '85366'],
    ];

    public function run(): void
    {
        $warehouse = Location::query()->updateOrCreate(
            ['type' => LocationType::Warehouse, 'name' => self::CENTRAL_WAREHOUSE],
            ['is_active' => true, 'sort_order' => 0],
        );

        foreach (self::SHOPS as $index => $shop) {
            Location::query()->updateOrCreate(
                ['type' => LocationType::Shop, 'name' => $shop['name']],
                [
                    'address' => $shop['address'],
                    'phones' => $shop['phones'],
                    'commercial_register_id' => CommercialRegister::query()->where('number', $shop['register'])->value('id'),
                    'supplying_warehouse_id' => $warehouse->id,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ],
            );
        }
    }
}
