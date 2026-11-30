<?php

use App\Support\Quantity;

it('shows stock in packages as a two-decimal number [UNT-06]', function (int $pieces, int $perPackage, string $expected) {
    expect(Quantity::packages($pieces, $perPackage))->toBe($expected);
})->with([
    'the document example: 50 packages + 4 pieces of 36' => [1804, 36, '50.11'],
    'whole packages' => [600, 12, '50.00'],
    'a few loose pieces of a large package' => [7205, 144, '50.03'],
    'less than a package' => [7, 12, '0.58'],
    'zero' => [0, 12, '0.00'],
    'negative shop stock' => [-1804, 36, '-50.11'],
    'one piece per package' => [5, 1, '5.00'],
]);

it('splits pieces into whole packages and loose pieces for two-field input [UNT-05, BR-01]', function () {
    expect(Quantity::split(1804, 36))->toBe(['packages' => 50, 'loose' => 4]);
});

it('sends the pieces with their display form', function () {
    expect(Quantity::toArray(1804, 36))->toBe(['qty_pieces' => 1804, 'packages' => '50.11']);
});

it('rejects a package size below one', function () {
    Quantity::packages(10, 0);
})->throws(InvalidArgumentException::class);
