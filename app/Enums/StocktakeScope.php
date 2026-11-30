<?php

namespace App\Enums;

/**
 * Values of stocktakes.scope, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum StocktakeScope: string implements HasLabel
{
    case Full = 'full';
    case Category = 'category';

    /** Arabic label from the requirements document: STK-01. */
    public function label(): string
    {
        return match ($this) {
            self::Full => 'كامل',
            self::Category => 'تصنيف',
        };
    }
}
