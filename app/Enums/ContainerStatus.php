<?php

namespace App\Enums;

/**
 * Values of containers.status, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum ContainerStatus: string implements HasLabel
{
    case Draft = 'draft';
    case Confirmed = 'confirmed';

    /** Arabic label from the requirements document: CNT-05, section 8. */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::Confirmed => 'مؤكدة',
        };
    }
}
