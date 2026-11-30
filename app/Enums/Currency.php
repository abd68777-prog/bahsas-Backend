<?php

namespace App\Enums;

/**
 * Values of invoices.currency, returns.currency, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum Currency: string implements HasLabel
{
    case Usd = 'USD';
    case Syp = 'SYP';

    /** Arabic label from the requirements document: section 8. */
    public function label(): string
    {
        return match ($this) {
            self::Usd => 'دولار',
            self::Syp => 'ليرة',
        };
    }
}
