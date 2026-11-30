<?php

namespace App\Models;

use Database\Factories\DistributionScheduleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The shop of the day: one shop per weekday, 0 = Saturday … 6 = Friday (SCH-01, SCH-02).
 */
class DistributionSchedule extends Model
{
    /** @use HasFactory<DistributionScheduleFactory> */
    use HasFactory;

    protected $table = 'distribution_schedule';

    /** @var list<string> */
    protected $fillable = [
        'weekday',
        'location_id',
        'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
        ];
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
