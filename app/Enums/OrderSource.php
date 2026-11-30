<?php

namespace App\Enums;

/**
 * Values of orders.source, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum OrderSource: string implements HasLabel
{
    case Customer = 'customer';
    case SalesRep = 'sales_rep';

    /** Arabic label from the requirements document: section 8. */
    public function label(): string
    {
        return match ($this) {
            self::Customer => 'زبون',
            self::SalesRep => 'مندوب',
        };
    }
}
