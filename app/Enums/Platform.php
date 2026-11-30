<?php

namespace App\Enums;

/**
 * Values of device_tokens.platform, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum Platform: string implements HasLabel
{
    case Ios = 'ios';
    case Android = 'android';

    /** Arabic label from the requirements document: section 2 (iOS and Android). */
    public function label(): string
    {
        return match ($this) {
            self::Ios => 'iOS',
            self::Android => 'Android',
        };
    }
}
