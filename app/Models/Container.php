<?php

namespace App\Models;

use App\Enums\ContainerStatus;
use Database\Factories\ContainerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Incoming shipment: saved as draft, then confirmed; no edits after confirmation (CNT-01 – CNT-06).
 */
class Container extends Model
{
    /** @use HasFactory<ContainerFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'number',
        'arrival_date',
        'warehouse_id',
        'status',
        'notes',
        'created_by',
        'confirmed_by',
        'confirmed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'arrival_date' => 'date',
            'status' => ContainerStatus::class,
            'confirmed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Location, $this> */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'warehouse_id');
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

    /** @return HasMany<ContainerItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ContainerItem::class);
    }

    /** @return HasMany<DisplayCollection, $this> */
    public function collections(): HasMany
    {
        return $this->hasMany(DisplayCollection::class);
    }
}
