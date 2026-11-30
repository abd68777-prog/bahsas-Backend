<?php

namespace App\Models;

use App\Enums\SupplyRequestStatus;
use Database\Factories\SupplyRequestStatusHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Who changed a supply request status and when (REQ-06, REQ-10).
 */
class SupplyRequestStatusHistory extends Model
{
    /** @use HasFactory<SupplyRequestStatusHistoryFactory> */
    use HasFactory;

    protected $table = 'supply_request_status_history';

    /** The table has created_at only. */
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'supply_request_id',
        'status',
        'user_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => SupplyRequestStatus::class,
        ];
    }

    /** @return BelongsTo<SupplyRequest, $this> */
    public function supplyRequest(): BelongsTo
    {
        return $this->belongsTo(SupplyRequest::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
