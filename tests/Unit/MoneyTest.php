<?php

use App\Support\Money;
use Brick\Math\BigDecimal;
use Brick\Math\Exception\RoundingNecessaryException;

it('formats USD amounts as strings with two decimals', function (string|int $amount, string $expected) {
    expect(Money::format($amount))->toBe($expected);
})->with([
    ['12.5', '12.50'],
    [12, '12.00'],
    ['0', '0.00'],
    ['-3.1', '-3.10'],
    ['170.00', '170.00'],
]);

it('rounds half up when an amount has more decimals than the scale', function () {
    expect(Money::format('2.345'))->toBe('2.35')
        ->and(Money::format('2.344'))->toBe('2.34');
});

it('formats SYP amounts as whole numbers', function () {
    expect(Money::format('2567000.00', Money::SYP_SCALE))->toBe('2567000');
});

it('keeps decimal arithmetic exact where float would drift', function () {
    $sum = Money::of('0.1')->plus('0.2');

    expect($sum->isEqualTo('0.3'))->toBeTrue()
        ->and(Money::format($sum))->toBe('0.30');
});

it('parses into BigDecimal without losing precision', function () {
    expect(Money::of('15100.00'))->toBeInstanceOf(BigDecimal::class)
        ->and(Money::of('170.00')->multipliedBy('15100')->isEqualTo('2567000'))->toBeTrue();
});

it('refuses to silently drop precision outside format', function () {
    Money::of('1.005')->toScale(2);
})->throws(RoundingNecessaryException::class);
