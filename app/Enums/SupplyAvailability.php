<?php

namespace App\Enums;

/**
 * Values of supply_request_items.availability, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum SupplyAvailability: string implements HasLabel
{
    case Full = 'full';
    case Partial = 'partial';
    case Unavailable = 'unavailable';

    /** Arabic label from the requirements document: REQ-04. */
    public function label(): string
    {
        return match ($this) {
            self::Full => 'متوفر كليًا',
            self::Partial => 'متوفر جزئيًا',
            self::Unavailable => 'غير متوفر',
        };
    }
}
