<?php

use App\Enums\AdjustmentType;
use App\Enums\BulkPriceScope;
use App\Enums\ContainerStatus;
use App\Enums\Currency;
use App\Enums\HasLabel;
use App\Enums\InvoiceLineType;
use App\Enums\InvoiceRevisionAction;
use App\Enums\LocationAvailabilityStatus;
use App\Enums\LocationType;
use App\Enums\MovementType;
use App\Enums\NotificationChannel;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Platform;
use App\Enums\PricingStatus;
use App\Enums\Role;
use App\Enums\StocktakeScope;
use App\Enums\StocktakeSource;
use App\Enums\StocktakeStatus;
use App\Enums\SupplyAvailability;
use App\Enums\SupplyRequestStatus;
use App\Enums\TransferStatus;
use App\Enums\UserStatus;
use Illuminate\Support\Facades\DB;

/*
| Every ENUM column in the database has a PHP backed enum with exactly the same
| values in the same order, and no status is ever free text (CLAUDE.md §9).
*/

/** @return array<string, class-string<BackedEnum>> */
function enumColumns(): array
{
    return [
        'users.role' => Role::class,
        'users.status' => UserStatus::class,
        'locations.type' => LocationType::class,
        'location_availability.status' => LocationAvailabilityStatus::class,
        'products.pricing_status' => PricingStatus::class,
        'stock_movements.type' => MovementType::class,
        'containers.status' => ContainerStatus::class,
        'transfers.status' => TransferStatus::class,
        'supply_requests.status' => SupplyRequestStatus::class,
        'supply_request_items.availability' => SupplyAvailability::class,
        'stocktakes.scope' => StocktakeScope::class,
        'stocktakes.source' => StocktakeSource::class,
        'stocktakes.status' => StocktakeStatus::class,
        'bulk_price_changes.scope' => BulkPriceScope::class,
        'bulk_price_changes.mode' => AdjustmentType::class,
        'orders.source' => OrderSource::class,
        'orders.status' => OrderStatus::class,
        'invoices.currency' => Currency::class,
        'returns.currency' => Currency::class,
        'invoices.discount_type' => AdjustmentType::class,
        'invoices.payment_status' => PaymentStatus::class,
        'invoice_items.line_type' => InvoiceLineType::class,
        'invoice_items.markup_type' => AdjustmentType::class,
        'invoice_items.line_discount_type' => AdjustmentType::class,
        'invoice_revisions.action' => InvoiceRevisionAction::class,
        'notifications.channel' => NotificationChannel::class,
        'device_tokens.platform' => Platform::class,
    ];
}

/** @return array<string, list<string>> column => ENUM values, read from information_schema */
function databaseEnumColumns(): array
{
    $rows = DB::select(
        "SELECT TABLE_NAME AS t, COLUMN_NAME AS c, COLUMN_TYPE AS type
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND DATA_TYPE = 'enum'"
    );

    $columns = [];
    foreach ($rows as $row) {
        preg_match_all("/'((?:[^'\\\\]|\\\\.|'')*)'/", $row->type, $matches);
        $columns["{$row->t}.{$row->c}"] = $matches[1];
    }

    return $columns;
}

it('matches the database ENUM values exactly, in order', function (string $column, string $enum) {
    $database = databaseEnumColumns();

    expect($database)->toHaveKey($column)
        ->and(array_map(fn (BackedEnum $case) => $case->value, $enum::cases()))->toBe($database[$column]);
})->with(fn () => collect(enumColumns())->map(fn ($enum, $column) => [$column, $enum])->all());

it('has a PHP enum for every ENUM column in the database', function () {
    $unmapped = array_diff(array_keys(databaseEnumColumns()), array_keys(enumColumns()));

    expect($unmapped)->toBe([]);
});

it('implements HasLabel in every enum', function (string $enum) {
    expect(is_subclass_of($enum, HasLabel::class))->toBeTrue();
})->with(fn () => array_values(array_unique(enumColumns())));

it('has an Arabic label for every case', function (HasLabel $case) {
    expect($case->label())->toBeString()->not->toBeEmpty()->toMatch('/\p{Arabic}|iOS|Android|Push|Excel/u');
})->with(fn () => collect(enumColumns())->unique()->flatMap(fn (string $enum) => $enum::cases())->all());
