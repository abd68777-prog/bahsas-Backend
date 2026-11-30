<?php

namespace App\Enums;

/**
 * Values of bulk_price_changes.scope, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum BulkPriceScope: string implements HasLabel
{
    case Category = 'category';
    case Selected = 'selected';

    /** Arabic label from the requirements document: PRC-04. */
    public function label(): string
    {
        return match ($this) {
            self::Category => 'تصنيف',
            self::Selected => 'منتجات مختارة',
        };
    }
}
