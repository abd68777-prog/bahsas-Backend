<?php

namespace Database\Seeders;

use App\Enums\LocationType;
use App\Enums\PricingStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DistributionSchedule;
use App\Models\ExchangeRate;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Models\Unit;
use App\Models\User;
use App\Models\VariantPrice;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Development data on top of DatabaseSeeder. Never runs in production, and is
 * never called from DatabaseSeeder:
 *
 *     php artisan migrate:fresh --seed && php artisan db:seed --class=DemoSeeder
 *
 * Creates one account per role at the right location, a priced catalog with
 * a few products awaiting pricing, an exchange rate, the weekly distribution
 * schedule and some customers. No stock balances: qty_pieces is written by
 * StockService only, so demo opening stock is added once that service exists.
 */
class DemoSeeder extends Seeder
{
    public const ADMIN_EMAIL = 'admin@demo.bahsas.local';

    /** @var array<string, list<string>> category => product names */
    private const CATALOG = [
        'عدد كهربائية' => ['مثقب كهربائي 13 مم', 'صاروخ قص 115 مم', 'مفك براغي شحن'],
        'عدد يدوية' => ['طقم مفكات 6 قطع', 'مطرقة 500 غ', 'كماشة 8 إنش'],
        'أدوات منزلية' => ['طقم طناجر ستانلس', 'مصفاة معدنية', 'سكين مطبخ'],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder must never run in production.');
        }

        if (User::query()->where('email', self::ADMIN_EMAIL)->exists()) {
            $this->command?->warn('Demo data already exists; run migrate:fresh --seed first to rebuild it.');

            return;
        }

        $owner = User::query()->where('role', Role::Owner)->firstOrFail();
        $warehouse = Location::query()->where('type', LocationType::Warehouse)->orderBy('id')->firstOrFail();
        $shops = Location::query()->where('type', LocationType::Shop)->orderBy('sort_order')->get();

        if ($shops->isEmpty()) {
            throw new RuntimeException('No shops found; run the base seeders first.');
        }

        $this->seedUsers($warehouse, $shops);
        $this->seedCatalog($owner, $warehouse);

        ExchangeRate::factory()->create(['rate_syp' => '15100.00', 'created_by' => $owner->id]);

        $shopIds = $shops->modelKeys();
        foreach (range(0, 6) as $weekday) {
            DistributionSchedule::query()->updateOrCreate(
                ['weekday' => $weekday],
                ['location_id' => $shopIds[$weekday % count($shopIds)], 'updated_by' => $owner->id],
            );
        }

        Customer::factory()->count(10)->create(['created_by' => $owner->id]);
    }

    /** @param Collection<int, Location> $shops */
    private function seedUsers(Location $warehouse, Collection $shops): void
    {
        User::factory()->admin()->create(['email' => self::ADMIN_EMAIL, 'name' => 'أدمن تجريبي']);
        User::factory()->warehouseManager($warehouse)->create(['email' => 'manager@demo.bahsas.local', 'name' => 'مسؤول المستودع']);
        User::factory()->warehouseWorker($warehouse)->create(['email' => 'worker@demo.bahsas.local', 'name' => 'عامل المستودع']);

        foreach ($shops as $index => $shop) {
            User::factory()->shopOwner($shop)->create([
                'email' => 'shop'.($index + 1).'@demo.bahsas.local',
                'name' => 'صاحب '.$shop->name,
            ]);
        }

        User::factory()->salesRep()->count(2)->sequence(
            ['email' => 'rep1@demo.bahsas.local', 'name' => 'مندوب 1'],
            ['email' => 'rep2@demo.bahsas.local', 'name' => 'مندوب 2'],
        )->create();

        $customers = User::factory()->customer()->count(3)->create();
        foreach ($customers as $customer) {
            Customer::factory()->create([
                'name' => $customer->name,
                'phone' => $customer->phone,
                'user_id' => $customer->id,
            ]);
        }
    }

    private function seedCatalog(User $owner, Location $warehouse): void
    {
        $piece = Unit::query()->where('name', 'قطعة')->firstOrFail();
        $dozen = Unit::query()->where('name', 'دزينة')->firstOrFail();
        $package = Unit::query()->where('is_package', true)->firstOrFail();
        $manager = User::query()->where('role', Role::WarehouseManager)->where('location_id', $warehouse->id)->firstOrFail();

        $sort = 0;
        foreach (self::CATALOG as $categoryName => $productNames) {
            $category = Category::factory()->create(['name' => $categoryName, 'sort_order' => ++$sort]);

            foreach ($productNames as $index => $name) {
                // The last product of each category is still awaiting pricing (CAT-11),
                // added by the warehouse manager without any price (BR-24).
                $pending = $index === array_key_last($productNames);

                $product = Product::factory()->create([
                    'category_id' => $category->id,
                    'name' => $name,
                    'search_text' => $name,
                    'pricing_unit_id' => $package->id,
                    'pricing_status' => $pending ? PricingStatus::Pending : PricingStatus::Priced,
                    'sort_order' => $index + 1,
                    'created_by' => $pending ? $manager->id : $owner->id,
                ]);

                ProductUnit::factory()->create(['product_id' => $product->id, 'unit_id' => $piece->id, 'pieces_per_unit' => 1]);
                ProductUnit::factory()->create(['product_id' => $product->id, 'unit_id' => $dozen->id, 'pieces_per_unit' => 12]);
                $packageUnit = ProductUnit::factory()->create(['product_id' => $product->id, 'unit_id' => $package->id, 'pieces_per_unit' => 36]);

                foreach (['صغير', 'كبير'] as $variantIndex => $variantName) {
                    $variant = ProductVariant::factory()->create([
                        'product_id' => $product->id,
                        'name' => $variantName,
                        'sort_order' => $variantIndex + 1,
                        'cost_price_usd' => $pending ? null : (40 + 10 * $variantIndex).'.00',
                    ]);

                    if (! $pending) {
                        VariantPrice::factory()->create([
                            'variant_id' => $variant->id,
                            'product_unit_id' => $packageUnit->id,
                            'price_usd' => (55 + 10 * $variantIndex).'.00',
                            'updated_by' => $owner->id,
                        ]);
                    }
                }
            }
        }
    }
}
