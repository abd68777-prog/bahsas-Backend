<?php

namespace App\Models;

use Database\Factories\TransferItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Transfer line, with the wholesale price per piece for reference on the document (TRF-02, TRF-04).
 */
class TransferItem extends Model
{
    /** @use HasFactory<TransferItemFactory> */
    use HasFactory;

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'transfer_id',
        'variant_id',
        'qty_pieces',
        'wholesale_price_usd',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'qty_pieces' => 'integer',
            'wholesale_price_usd' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Transfer, $this> */
    public function transfer(): BelongsTo
    {
        return $this->belongsTo(Transfer::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
