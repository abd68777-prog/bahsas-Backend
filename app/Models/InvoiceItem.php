<?php

namespace App\Models;

use App\Enums\AdjustmentType;
use App\Enums\InvoiceLineType;
use Database\Factories\InvoiceItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Invoice line: an item or an explanatory discount line. Wholesale price and retail markup
 * are stored separately; only the final price is printed (BIL-02, BIL-03, PRC-11 – PRC-13, IVF-10, BR-25).
 */
class InvoiceItem extends Model
{
    /** @use HasFactory<InvoiceItemFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'invoice_id',
        'line_type',
        'variant_id',
        'product_unit_id',
        'description',
        'variant_name',
        'unit_name',
        'origin',
        'pieces_per_unit',
        'quantity',
        'wholesale_price',
        'markup_type',
        'markup_value',
        'final_unit_price',
        'line_discount_type',
        'line_discount_value',
        'line_total',
        'sort_order',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'line_type' => InvoiceLineType::class,
            'pieces_per_unit' => 'integer',
            'quantity' => 'integer',
            'wholesale_price' => 'decimal:2',
            'markup_type' => AdjustmentType::class,
            'markup_value' => 'decimal:2',
            'final_unit_price' => 'decimal:2',
            'line_discount_type' => AdjustmentType::class,
            'line_discount_value' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /** @return BelongsTo<ProductUnit, $this> */
    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class);
    }

    /** @return HasMany<ReturnItem, $this> */
    public function returnItems(): HasMany
    {
        return $this->hasMany(ReturnItem::class);
    }
}
