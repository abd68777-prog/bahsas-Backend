<?php

namespace App\Enums;

/**
 * Values of notifications.channel, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum NotificationChannel: string implements HasLabel
{
    case Push = 'push';
    case Panel = 'panel';

    /** Arabic label from the requirements document: NTF-05, NTF-07. */
    public function label(): string
    {
        return match ($this) {
            self::Push => 'إشعار Push',
            self::Panel => 'تنبيه داخل اللوحة',
        };
    }
}
