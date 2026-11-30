<?php

namespace App\Providers;

use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The `api` guard (config/auth.php): the user that VerifyClerkToken resolved
        // from the Clerk token, or none. No sessions [USR-09].
        Auth::viaRequest('clerk', function (Request $request): ?Models\User {
            $user = $request->attributes->get('clerk_user');

            return $user instanceof Models\User ? $user : null;
        });

        // Outside production: fail on lazy loading, unknown attributes and
        // attributes silently dropped by $fillable, so mistakes surface in tests.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Short, stable names in stock_movements.reference_type and
        // audit_logs.auditable_type instead of class names. Never rename an alias:
        // it is stored in the database.
        Relation::enforceMorphMap([
            'user' => Models\User::class,
            'commercial_register' => Models\CommercialRegister::class,
            'location' => Models\Location::class,
            'location_availability' => Models\LocationAvailability::class,
            'distribution_schedule' => Models\DistributionSchedule::class,
            'schedule_exception' => Models\ScheduleException::class,
            'category' => Models\Category::class,
            'collection' => Models\DisplayCollection::class,
            'unit' => Models\Unit::class,
            'product' => Models\Product::class,
            'product_image' => Models\ProductImage::class,
            'product_variant' => Models\ProductVariant::class,
            'product_unit' => Models\ProductUnit::class,
            'variant_price' => Models\VariantPrice::class,
            'bulk_price_change' => Models\BulkPriceChange::class,
            'price_history' => Models\PriceHistory::class,
            'exchange_rate' => Models\ExchangeRate::class,
            'stock_balance' => Models\StockBalance::class,
            'stock_movement' => Models\StockMovement::class,
            'container' => Models\Container::class,
            'container_item' => Models\ContainerItem::class,
            'transfer' => Models\Transfer::class,
            'transfer_item' => Models\TransferItem::class,
            'supply_request' => Models\SupplyRequest::class,
            'supply_request_item' => Models\SupplyRequestItem::class,
            'supply_request_status_history' => Models\SupplyRequestStatusHistory::class,
            'stocktake' => Models\Stocktake::class,
            'stocktake_item' => Models\StocktakeItem::class,
            'customer' => Models\Customer::class,
            'order' => Models\Order::class,
            'order_item' => Models\OrderItem::class,
            'order_status_history' => Models\OrderStatusHistory::class,
            'invoice' => Models\Invoice::class,
            'invoice_item' => Models\InvoiceItem::class,
            'invoice_revision' => Models\InvoiceRevision::class,
            'return' => Models\SalesReturn::class,
            'return_item' => Models\ReturnItem::class,
            'notification' => Models\Notification::class,
            'device_token' => Models\DeviceToken::class,
            'audit_log' => Models\AuditLog::class,
            'setting' => Models\Setting::class,
        ]);
    }
}
