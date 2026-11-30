<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/**
 * Quantities are stored and sent as whole pieces (BR-01). For display, every
 * quantity also goes out as `packages`: the pieces divided by the pieces per
 * package, as a decimal with two places (UNT-06):
 * 1,804 pieces at 36 per package = "50.11".
 */
final class Quantity
{
    /**
     * Splits pieces into whole packages and loose pieces, the two input fields
     * of UNT-05. Negative stock (shops only) keeps its sign on both parts.
     *
     * @return array{packages: int, loose: int}
     */
    public static function split(int $pieces, int $piecesPerPackage): array
    {
        self::guard($piecesPerPackage);

        return [
            'packages' => intdiv($pieces, $piecesPerPackage),
            'loose' => $pieces % $piecesPerPackage,
        ];
    }

    /**
     * Display form (UNT-06): pieces ÷ pieces per package, two decimals, half up.
     * 1,804 at 36 → "50.11"; 600 at 12 → "50.00"; -1,804 at 36 → "-50.11".
     */
    public static function packages(int $pieces, int $piecesPerPackage): string
    {
        self::guard($piecesPerPackage);

        return BigDecimal::of($pieces)
            ->dividedBy($piecesPerPackage, 2, RoundingMode::HalfUp)
            ->toString();
    }

    /**
     * The pair every API quantity is sent as.
     *
     * @return array{qty_pieces: int, packages: string}
     */
    public static function toArray(int $pieces, int $piecesPerPackage): array
    {
        return [
            'qty_pieces' => $pieces,
            'packages' => self::packages($pieces, $piecesPerPackage),
        ];
    }

    private static function guard(int $piecesPerPackage): void
    {
        if ($piecesPerPackage < 1) {
            throw new InvalidArgumentException('piecesPerPackage must be at least 1.');
        }
    }
}
