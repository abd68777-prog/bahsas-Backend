<?php

namespace App\Enums;

/**
 * Values of stocktakes.status, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum StocktakeStatus: string implements HasLabel
{
    case Draft = 'draft';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    /** Arabic label from the requirements document: derived: same pattern as containers and transfers. */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::Confirmed => 'مؤكد',
            self::Cancelled => 'ملغى',
        };
    }
}
