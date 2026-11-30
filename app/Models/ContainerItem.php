<?php

namespace App\Models;

use Database\Factories\ContainerItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Container line as entered (packages + loose pieces) and its total in pieces (CNT-02, UNT-05).
 */
class ContainerItem extends Model
{
    /** @use HasFactory<ContainerItemFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'container_id',
        'variant_id',
        'packages',
        'loose_pieces',
        'qty_pieces',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'packages' => 'integer',
            'loose_pieces' => 'integer',
            'qty_pieces' => 'integer',
        ];
    }

    /** @return BelongsTo<Container, $this> */
    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
