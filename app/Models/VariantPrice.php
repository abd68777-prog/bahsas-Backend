<?php

namespace App\Models;

use Database\Factories\VariantPriceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Wholesale price in USD of a variant for its pricing unit, or an override for another unit
 * (PRC-01 – PRC-04, UNT-04). Owner only.
 */
class VariantPrice extends Model
{
    /** @use HasFactory<VariantPriceFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'variant_id',
        'product_unit_id',
        'price_usd',
        'is_override',
        'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'price_usd' => 'decimal:2',
            'is_override' => 'boolean',
        ];
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /** @return BelongsTo<ProductUnit, $this> */
    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class);
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @return HasMany<PriceHistory, $this> */
    public function history(): HasMany
    {
        return $this->hasMany(PriceHistory::class);
    }
}
