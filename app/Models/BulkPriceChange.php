<?php

namespace App\Models;

use App\Enums\AdjustmentType;
use App\Enums\BulkPriceScope;
use Database\Factories\BulkPriceChangeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A bulk price change by percent or amount; its price_history rows link to it (PRC-04, PRC-05).
 */
class BulkPriceChange extends Model
{
    /** @use HasFactory<BulkPriceChangeFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'scope',
        'category_id',
        'mode',
        'value',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'scope' => BulkPriceScope::class,
            'mode' => AdjustmentType::class,
            'value' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<PriceHistory, $this> */
    public function priceHistory(): HasMany
    {
        return $this->hasMany(PriceHistory::class, 'bulk_change_id');
    }
}
