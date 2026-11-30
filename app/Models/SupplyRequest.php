<?php

namespace App\Models;

use App\Enums\SupplyRequestStatus;
use Database\Factories\SupplyRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Request from a shop or warehouse to its supplying warehouse; the worker prepares, the manager fulfils (REQ-01 – REQ-10, BR-20).
 */
class SupplyRequest extends Model
{
    /** @use HasFactory<SupplyRequestFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'number',
        'requesting_location_id',
        'supplying_warehouse_id',
        'status',
        'invoice_id',
        'order_id',
        'note',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'status' => SupplyRequestStatus::class,
        ];
    }

    /** @return BelongsTo<Location, $this> */
    public function requestingLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'requesting_location_id');
    }

    /** @return BelongsTo<Location, $this> */
    public function supplyingWarehouse(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'supplying_warehouse_id');
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<SupplyRequestItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(SupplyRequestItem::class);
    }

    /** @return HasMany<SupplyRequestStatusHistory, $this> */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(SupplyRequestStatusHistory::class);
    }

    /** @return HasMany<Transfer, $this> */
    public function transfers(): HasMany
    {
        return $this->hasMany(Transfer::class);
    }
}
