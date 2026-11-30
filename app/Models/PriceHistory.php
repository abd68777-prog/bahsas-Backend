<?php

namespace App\Models;

use Database\Factories\PriceHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Old and new price, who changed it and when (PRC-06, BR-18).
 */
class PriceHistory extends Model
{
    /** @use HasFactory<PriceHistoryFactory> */
    use HasFactory;

    protected $table = 'price_history';

    /** The table has created_at only. */
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'variant_price_id',
        'old_price_usd',
        'new_price_usd',
        'bulk_change_id',
        'changed_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'old_price_usd' => 'decimal:2',
            'new_price_usd' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<VariantPrice, $this> */
    public function variantPrice(): BelongsTo
    {
        return $this->belongsTo(VariantPrice::class);
    }

    /** @return BelongsTo<BulkPriceChange, $this> */
    public function bulkChange(): BelongsTo
    {
        return $this->belongsTo(BulkPriceChange::class, 'bulk_change_id');
    }

    /** @return BelongsTo<User, $this> */
    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
