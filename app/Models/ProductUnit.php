<?php

namespace App\Models;

use Database\Factories\ProductUnitFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A unit enabled for a product and its pieces per unit, shared by all variants (UNT-02 – UNT-08).
 * pieces_per_unit is locked (locked_at) after the first stock movement (UNT-08).
 */
class ProductUnit extends Model
{
    /** @use HasFactory<ProductUnitFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'product_id',
        'unit_id',
        'pieces_per_unit',
        'is_sellable',
        'locked_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'pieces_per_unit' => 'integer',
            'is_sellable' => 'boolean',
            'locked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<Unit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /** @return HasMany<VariantPrice, $this> */
    public function prices(): HasMany
    {
        return $this->hasMany(VariantPrice::class);
    }
}
