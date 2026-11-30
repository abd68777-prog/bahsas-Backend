<?php

namespace App\Enums;

/**
 * Values of transfers.status, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum TransferStatus: string implements HasLabel
{
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    /** Arabic label from the requirements document: TRF-07, section 8. */
    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'مؤكد',
            self::Cancelled => 'ملغى',
        };
    }
}
