<?php

namespace App\Models;

use App\Enums\AdjustmentType;
use App\Enums\Currency;
use App\Enums\PaymentStatus;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Sales document. Prices, exchange rate, register and tax numbers are copied at issue time
 * (BIL-01 – BIL-17, IVF-03 – IVF-09, BR-05, BR-16, BR-17, BR-19). Never deleted (BR-06).
 */
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'location_id',
        'year',
        'sequence',
        'number',
        'order_id',
        'customer_id',
        'currency',
        'exchange_rate',
        'commercial_register_no',
        'tax_no',
        'financial_no',
        'subtotal',
        'note_discounts_total',
        'discount_type',
        'discount_value',
        'discount_amount',
        'previous_balance',
        'previous_balance_note',
        'net_total',
        'net_total_syp',
        'payment_status',
        'status_note',
        'is_cancelled',
        'cancel_reason',
        'cancelled_by',
        'cancelled_at',
        'negative_stock_approved',
        'issued_by',
        'issued_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'sequence' => 'integer',
            'currency' => Currency::class,
            'exchange_rate' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'note_discounts_total' => 'decimal:2',
            'discount_type' => AdjustmentType::class,
            'discount_value' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'previous_balance' => 'decimal:2',
            'net_total' => 'decimal:2',
            'net_total_syp' => 'decimal:0',
            'payment_status' => PaymentStatus::class,
            'is_cancelled' => 'boolean',
            'cancelled_at' => 'datetime',
            'negative_stock_approved' => 'boolean',
            'issued_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /** @return BelongsTo<User, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /** @return HasMany<InvoiceItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /** @return HasMany<InvoiceRevision, $this> */
    public function revisions(): HasMany
    {
        return $this->hasMany(InvoiceRevision::class);
    }

    /** @return HasMany<SalesReturn, $this> */
    public function returns(): HasMany
    {
        return $this->hasMany(SalesReturn::class);
    }

    /** @return HasMany<SupplyRequest, $this> */
    public function supplyRequests(): HasMany
    {
        return $this->hasMany(SupplyRequest::class);
    }
}
