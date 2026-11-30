<?php

namespace App\Models;

use App\Enums\InvoiceRevisionAction;
use Database\Factories\InvoiceRevisionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Old and new snapshot and the reason for each invoice edit or cancellation (BIL-10, BIL-12).
 */
class InvoiceRevision extends Model
{
    /** @use HasFactory<InvoiceRevisionFactory> */
    use HasFactory;

    /** The table has created_at only. */
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'invoice_id',
        'action',
        'old_snapshot',
        'new_snapshot',
        'reason',
        'user_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'action' => InvoiceRevisionAction::class,
            'old_snapshot' => 'array',
            'new_snapshot' => 'array',
        ];
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
