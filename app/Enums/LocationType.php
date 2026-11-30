<?php

namespace App\Enums;

/**
 * Values of locations.type, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum LocationType: string implements HasLabel
{
    case Warehouse = 'warehouse';
    case Shop = 'shop';

    /** Arabic label from the requirements document: glossary (LOC-01). */
    public function label(): string
    {
        return match ($this) {
            self::Warehouse => 'مستودع',
            self::Shop => 'محل',
        };
    }
}
