<?php

namespace App\Models;

use App\Enums\SupplyAvailability;
use Database\Factories\SupplyRequestItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Requested quantity, the manager's decision per line, and the fulfilled quantity (REQ-01, REQ-04, REQ-05).
 */
class SupplyRequestItem extends Model
{
    /** @use HasFactory<SupplyRequestItemFactory> */
    use HasFactory;

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'supply_request_id',
        'variant_id',
        'requested_qty_pieces',
        'availability',
        'fulfilled_qty_pieces',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'requested_qty_pieces' => 'integer',
            'availability' => SupplyAvailability::class,
            'fulfilled_qty_pieces' => 'integer',
        ];
    }

    /** @return BelongsTo<SupplyRequest, $this> */
    public function supplyRequest(): BelongsTo
    {
        return $this->belongsTo(SupplyRequest::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
