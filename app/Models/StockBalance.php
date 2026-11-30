<?php

namespace App\Models;

use Database\Factories\StockBalanceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stock of one variant at one location, in pieces (INV-01, INV-03, INV-08, INV-10, BR-04).
 *
 * WARNING: qty_pieces is written by StockService::move() only, together with its
 * stock_movements row, in one transaction under lockForUpdate() (NFR-05). It is
 * deliberately not fillable; never set it anywhere else.
 */
class StockBalance extends Model
{
    /** @use HasFactory<StockBalanceFactory> */
    use HasFactory;

    /** The table has updated_at only. */
    public const CREATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'variant_id',
        'location_id',
        'min_qty',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'qty_pieces' => 'integer',
            'min_qty' => 'integer',
        ];
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
