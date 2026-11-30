<?php

namespace App\Enums;

/**
 * Values of products.pricing_status, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum PricingStatus: string implements HasLabel
{
    case Pending = 'pending';
    case Priced = 'priced';

    /** Arabic label from the requirements document: CAT-11, section 8. */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'بانتظار التسعير',
            self::Priced => 'مسعّر',
        };
    }
}
