<?php

namespace App\Models;

use App\Enums\LocationAvailabilityStatus;
use Database\Factories\LocationAvailabilityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A period when a shop is unavailable; it then gets no orders and is hidden from customers (LOC-05, BR-12).
 */
class LocationAvailability extends Model
{
    /** @use HasFactory<LocationAvailabilityFactory> */
    use HasFactory;

    protected $table = 'location_availability';

    /** @var list<string> */
    protected $fillable = [
        'location_id',
        'status',
        'starts_at',
        'ends_at',
        'reason',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => LocationAvailabilityStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
