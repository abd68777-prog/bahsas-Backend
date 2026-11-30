<?php

use App\Enums\Currency;
use App\Enums\InvoiceRevisionAction;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\SupplyRequestStatus;
use App\Models\Container;
use App\Models\Invoice;
use App\Models\InvoiceRevision;
use App\Models\Location;
use App\Models\OrderStatusHistory;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\SupplyRequestStatusHistory;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Schema;

/*
| Notion task 10: every table has a model with explicit $fillable, casts and
| relations, and every model can be created through its factory.
*/

/** @return list<class-string<Model>> */
function modelClasses(): array
{
    return array_map(
        fn (string $file) => sprintf('App\Models\%s', basename($file, '.php')),
        glob(__DIR__.'/../../app/Models/*.php') ?: [],
    );
}

/** @return list<string> methods declared on the model that return an Eloquent relation */
function relationMethods(string $class): array
{
    $methods = [];
    foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        $type = $method->getReturnType();
        if ($method->class === $class && $type instanceof ReflectionNamedType && is_subclass_of($type->getName(), Relation::class)) {
            $methods[] = $method->getName();
        }
    }

    return $methods;
}

it('creates every model through its factory', function (string $class) {
    $model = $class::factory()->create();

    $this->assertModelExists($model);
})->with(modelClasses());

it('loads every relation of every model', function (string $class) {
    $model = $class::factory()->create()->fresh();

    foreach (relationMethods($class) as $relation) {
        expect(fn () => $model->{$relation}()->getResults())->not->toThrow(Throwable::class);
    }
})->with(modelClasses());

it('declares an explicit $fillable and never unguards', function (string $class) {
    $model = new $class;

    expect($model->getFillable())->not->toBeEmpty()
        ->and($model->getGuarded())->toBe(['*']);
})->with(modelClasses());

it('has a model for every table', function () {
    $withoutModel = [
        // Laravel's own tables
        'migrations', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
        // pivot tables, used through belongsToMany
        'collection_product', 'favorites',
        // composite primary key; locked and incremented with the query builder (BR-07)
        'invoice_sequences',
    ];
    $tables = Schema::getTableListing(schema: DB::getDatabaseName(), schemaQualified: false);
    $modelTables = array_map(fn (string $class) => (new $class)->getTable(), modelClasses());

    expect(array_values(array_diff($tables, $modelTables, $withoutModel)))->toBe([])
        ->and(array_values(array_diff($modelTables, $tables)))->toBe([]);
});

it('casts money to strings, enums to enums and JSON to arrays', function () {
    $invoice = Invoice::factory()->create()->fresh();

    expect($invoice->net_total)->toBe('170.00')
        ->and($invoice->exchange_rate)->toBe('15100.00')
        ->and($invoice->net_total_syp)->toBe('2567000')
        ->and($invoice->currency)->toBe(Currency::Usd)
        ->and($invoice->payment_status)->toBe(PaymentStatus::PendingPosting)
        ->and($invoice->is_cancelled)->toBeFalse();

    $revision = InvoiceRevision::factory()->create()->fresh();
    expect($revision->action)->toBe(InvoiceRevisionAction::Edit)
        ->and($revision->old_snapshot)->toBe(['net_total' => '170.00']);

    expect(Location::factory()->create()->fresh()->latitude)->toMatch('/^33\.5\d{6}$/');
});

it('casts the VARCHAR status of both status-history tables to their enums', function () {
    expect(OrderStatusHistory::factory()->create()->fresh()->status)->toBe(OrderStatus::Preparing)
        ->and(SupplyRequestStatusHistory::factory()->create()->fresh()->status)->toBe(SupplyRequestStatus::Preparing);
});

it('stores morph aliases instead of class names', function () {
    $movement = StockMovement::factory()->create()->fresh();

    expect($movement->reference_type)->toBe('container')
        ->and($movement->reference)->toBeInstanceOf(Container::class);
});

it('refuses to mass-assign stock_balances.qty_pieces (only StockService writes it)', function () {
    new StockBalance(['qty_pieces' => 5]);
})->throws(MassAssignmentException::class);
