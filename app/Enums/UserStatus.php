<?php

namespace App\Enums;

/**
 * Values of users.status, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum UserStatus: string implements HasLabel
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Deleted = 'deleted';

    /** Arabic label from the requirements document: derived from USR-02 (suspend) and USR-07 (delete). */
    public function label(): string
    {
        return match ($this) {
            self::Active => 'فعّال',
            self::Suspended => 'موقوف',
            self::Deleted => 'محذوف',
        };
    }
}
