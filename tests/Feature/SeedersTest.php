<?php

use App\Enums\LocationType;
use App\Enums\PricingStatus;
use App\Enums\Role;
use App\Models\CommercialRegister;
use App\Models\Location;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\OwnerSeeder;

/*
| Notion task 11: base data from the requirements document
| (UNT-09, IVF-02, LOC-02, section 13).
*/

it('seeds the four units with the package as the only package unit (UNT-09)', function () {
    $this->seed();

    expect(Unit::query()->orderBy('sort_order')->pluck('name')->all())->toBe(['قطعة', 'علبة', 'دزينة', 'طرد'])
        ->and(Unit::query()->where('is_package', true)->pluck('name')->all())->toBe(['طرد']);
});

it('seeds the three commercial registers (IVF-02)', function () {
    $this->seed();

    expect(CommercialRegister::query()->orderBy('number')->pluck('number')->all())->toBe(['69375', '85366', '94539']);
});

it('seeds the four shops from section 13, supplied by the central warehouse (LOC-02)', function () {
    $this->seed();

    $warehouses = Location::query()->where('type', LocationType::Warehouse)->get();
    expect($warehouses)->toHaveCount(1)
        ->and($warehouses->first()?->name)->toBe(LocationSeeder::CENTRAL_WAREHOUSE);

    $shops = Location::query()->with('commercialRegister')->where('type', LocationType::Shop)->orderBy('sort_order')->get();
    expect($shops->map(fn (Location $shop) => [
        'name' => $shop->name,
        'address' => $shop->address,
        'phones' => $shop->phones,
        'register' => $shop->commercialRegister?->number,
    ])->all())->toBe(LocationSeeder::SHOPS)
        ->and($shops->pluck('supplying_warehouse_id')->unique()->all())->toBe([$warehouses->first()?->id])
        ->and($shops->every(fn (Location $shop) => $shop->is_active))->toBeTrue();
});

it('seeds the owner account from OWNER_EMAIL and one settings row', function () {
    $this->seed();

    $owners = User::query()->where('role', Role::Owner)->get();
    expect($owners)->toHaveCount(1)
        ->and($owners->first()?->email)->toBe('owner@bahsas.test')
        ->and($owners->first()?->location_id)->toBeNull();

    $settings = Setting::query()->sole();
    expect($settings->company_name)->toBe('مجموعة بحصاص التجارية')
        ->and($settings->tax_no)->toBeNull()
        ->and($settings->updated_by)->toBe($owners->first()?->id);
});

it('can be seeded again without duplicating anything', function () {
    $this->seed();
    $this->seed();

    expect(Unit::query()->count())->toBe(4)
        ->and(CommercialRegister::query()->count())->toBe(3)
        ->and(Location::query()->count())->toBe(5)
        ->and(User::query()->count())->toBe(1)
        ->and(Setting::query()->count())->toBe(1);
});

it('refuses to seed the owner without OWNER_EMAIL', function () {
    config(['bahsas.owner.email' => '']);

    $this->seed(OwnerSeeder::class);
})->throws(RuntimeException::class, 'OWNER_EMAIL');

it('seeds demo data with an account for every role and a partly priced catalog', function () {
    $this->seed();
    $this->seed(DemoSeeder::class);

    $roles = User::query()->pluck('role')->unique()->map(fn (Role $role) => $role->value)->sort()->values()->all();
    $allRoles = collect(Role::cases())->map(fn (Role $role) => $role->value)->sort()->values()->all();
    expect($roles)->toBe($allRoles);

    foreach (User::query()->whereIn('role', [Role::ShopOwner, Role::WarehouseManager, Role::WarehouseWorker])->with('location')->get() as $user) {
        $expected = $user->role === Role::ShopOwner ? LocationType::Shop : LocationType::Warehouse;
        expect($user->location?->type)->toBe($expected);
    }

    expect(Product::query()->where('pricing_status', PricingStatus::Priced)->count())->toBe(6)
        ->and(Product::query()->where('pricing_status', PricingStatus::Pending)->count())->toBe(3);
});

it('never runs the demo seeder in production', function () {
    app()->detectEnvironment(fn () => 'production');

    (new DemoSeeder)->run();
})->throws(RuntimeException::class, 'production');
