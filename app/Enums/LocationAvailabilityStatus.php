<?php

namespace App\Enums;

/**
 * Values of location_availability.status, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum LocationAvailabilityStatus: string implements HasLabel
{
    case Available = 'available';
    case Unavailable = 'unavailable';

    /** Arabic label from the requirements document: LOC-05. */
    public function label(): string
    {
        return match ($this) {
            self::Available => 'متوفر',
            self::Unavailable => 'غير متوفر',
        };
    }
}
