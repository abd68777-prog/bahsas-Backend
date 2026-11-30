<?php

use App\Support\Quantity;

it('shows pieces as packages and loose pieces [UNT-06]', function (int $pieces, int $perPackage, string $expected) {
    expect(Quantity::packages($pieces, $perPackage))->toBe($expected);
})->with([
    'the document example' => [611, 12, '50.11'],
    'whole packages' => [600, 12, '50.0'],
    'less than a package' => [7, 12, '0.7'],
    'zero' => [0, 12, '0.0'],
    'negative shop stock' => [-611, 12, '-50.11'],
    'one piece per package' => [5, 1, '5.0'],
]);

it('splits pieces into whole packages and loose pieces [BR-01]', function () {
    expect(Quantity::split(611, 12))->toBe(['packages' => 50, 'loose' => 11]);
});

it('sends the pieces with their display form', function () {
    expect(Quantity::toArray(611, 12))->toBe(['qty_pieces' => 611, 'packages' => '50.11']);
});

it('rejects a package size below one', function () {
    Quantity::packages(10, 0);
})->throws(InvalidArgumentException::class);
