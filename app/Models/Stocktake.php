<?php

namespace App\Models;

use App\Enums\StocktakeScope;
use App\Enums\StocktakeSource;
use App\Enums\StocktakeStatus;
use Database\Factories\StocktakeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Full or category stocktake of one location; differences are computed when confirmed (STK-01 – STK-06).
 */
class Stocktake extends Model
{
    /** @use HasFactory<StocktakeFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'location_id',
        'scope',
        'category_id',
        'source',
        'status',
        'created_by',
        'confirmed_by',
        'confirmed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'scope' => StocktakeScope::class,
            'source' => StocktakeSource::class,
            'status' => StocktakeStatus::class,
            'confirmed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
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

    /** @return BelongsTo<User, $this> */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /** @return HasMany<StocktakeItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(StocktakeItem::class);
    }
}
