<?php

namespace App\Models;

use Database\Factories\StocktakeItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Counted quantity, and the system quantity and difference at confirmation (STK-02, STK-03, STK-06).
 */
class StocktakeItem extends Model
{
    /** @use HasFactory<StocktakeItemFactory> */
    use HasFactory;

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'stocktake_id',
        'variant_id',
        'counted_packages',
        'counted_loose',
        'counted_qty_pieces',
        'system_qty_pieces',
        'difference_pieces',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'counted_packages' => 'integer',
            'counted_loose' => 'integer',
            'counted_qty_pieces' => 'integer',
            'system_qty_pieces' => 'integer',
            'difference_pieces' => 'integer',
        ];
    }

    /** @return BelongsTo<Stocktake, $this> */
    public function stocktake(): BelongsTo
    {
        return $this->belongsTo(Stocktake::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
