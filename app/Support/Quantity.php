<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Quantities are stored and sent as whole pieces (BR-01). For display, every
 * quantity also goes out as `packages`: whole packages and loose pieces,
 * written "50.11" = 50 packages + 11 pieces (UNT-06).
 */
final class Quantity
{
    /**
     * Splits pieces into whole packages and loose pieces. Negative stock (shops only)
     * keeps its sign on both parts.
     *
     * @return array{packages: int, loose: int}
     */
    public static function split(int $pieces, int $piecesPerPackage): array
    {
        if ($piecesPerPackage < 1) {
            throw new InvalidArgumentException('piecesPerPackage must be at least 1.');
        }

        return [
            'packages' => intdiv($pieces, $piecesPerPackage),
            'loose' => $pieces % $piecesPerPackage,
        ];
    }

    /**
     * Display form: 611 pieces at 12 per package → "50.11"; -611 → "-50.11".
     */
    public static function packages(int $pieces, int $piecesPerPackage): string
    {
        $split = self::split(abs($pieces), $piecesPerPackage);

        return ($pieces < 0 ? '-' : '').$split['packages'].'.'.$split['loose'];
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
}
