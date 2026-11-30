<?php

namespace App\Enums;

/**
 * Values of stocktakes.source, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum StocktakeSource: string implements HasLabel
{
    case Manual = 'manual';
    case Excel = 'excel';

    /** Arabic label from the requirements document: STK-02. */
    public function label(): string
    {
        return match ($this) {
            self::Manual => 'يدوي',
            self::Excel => 'ملف Excel',
        };
    }
}
