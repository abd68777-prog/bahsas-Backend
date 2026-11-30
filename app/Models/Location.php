<?php

namespace App\Models;

use App\Enums\LocationType;
use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Warehouse or shop; each has its own stock (LOC-01 – LOC-04).
 */
class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'type',
        'name',
        'address',
        'phones',
        'latitude',
        'longitude',
        'supplying_warehouse_id',
        'commercial_register_id',
        'is_active',
        'sort_order',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => LocationType::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Location, $this> */
    public function supplyingWarehouse(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'supplying_warehouse_id');
    }

    /** @return HasMany<Location, $this> */
    public function suppliedLocations(): HasMany
    {
        return $this->hasMany(Location::class, 'supplying_warehouse_id');
    }

    /** @return BelongsTo<CommercialRegister, $this> */
    public function commercialRegister(): BelongsTo
    {
        return $this->belongsTo(CommercialRegister::class);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<LocationAvailability, $this> */
    public function availabilities(): HasMany
    {
        return $this->hasMany(LocationAvailability::class);
    }

    /** @return HasMany<StockBalance, $this> */
    public function stockBalances(): HasMany
    {
        return $this->hasMany(StockBalance::class);
    }

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
