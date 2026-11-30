<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\BigNumber;
use Brick\Math\RoundingMode;

/**
 * Money is always decimal (brick/math), never float (CLAUDE.md §1),
 * and leaves the API as a string with fixed decimals: "12.50" (§4).
 */
final class Money
{
    /** Decimal places for USD amounts. SYP amounts are whole numbers (scale 0). */
    public const USD_SCALE = 2;

    public const SYP_SCALE = 0;

    /**
     * Parses a money value from the database, a request or a calculation.
     * Floats are rejected by the signature on purpose.
     */
    public static function of(BigNumber|int|string $amount): BigDecimal
    {
        return BigDecimal::of($amount);
    }

    /**
     * Formats an amount for the API: "12.50" for USD, "2567000" for SYP.
     * Rounds half up when the value has more decimals than the scale.
     *
     * @param  int<0, max>  $scale
     */
    public static function format(BigNumber|int|string $amount, int $scale = self::USD_SCALE): string
    {
        return BigDecimal::of($amount)->toScale($scale, RoundingMode::HalfUp)->toString();
    }
}
