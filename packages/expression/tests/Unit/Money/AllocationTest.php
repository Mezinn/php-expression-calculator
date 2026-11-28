<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Money\Currency;
use Mezinn\ExpressionCalculator\Money\InvalidAllocation;
use Mezinn\ExpressionCalculator\Money\Money;
use Mezinn\Number\Decimal;
use Mezinn\Number\RoundingMode;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * @param list<Money> $parts
 *
 * @return list<string>
 */
function amounts(array $parts): array
{
    return array_map(static fn(Money $part): string => $part->amount()->toString(), $parts);
}

it('splits by ratios without losing a cent', function (string $amount, array $ratios, array $expected): void {
    expect(amounts(Money::of($amount, 'EUR')->allocate(...$ratios)))->toBe($expected);
})->with([
    'equal parts' => ['100.00', [1, 1, 1], ['33.34', '33.33', '33.33']],
    'exact' => ['100.00', [1, 1], ['50.00', '50.00']],
    'weighted' => ['100.00', [70, 20, 10], ['70.00', '20.00', '10.00']],
    'largest remainder first' => ['0.05', [1, 3], ['0.01', '0.04']],
    'tie goes to the earlier party' => ['0.01', [1, 1], ['0.01', '0.00']],
    'zero ratio gets nothing' => ['10.00', [1, 0, 2], ['3.33', '0.00', '6.67']],
    'negative amount' => ['-100.00', [1, 1, 1], ['-33.34', '-33.33', '-33.33']],
    'more parties than cents' => ['0.02', [1, 1, 1], ['0.01', '0.01', '0.00']],
    'zero' => ['0.00', [1, 2], ['0.00', '0.00']],
]);

it('allocates currencies without minor units', function (): void {
    expect(amounts(Money::of(1000, 'JPY')->allocate(1, 1, 1)))->toBe(['334', '333', '333']);
});

it('keeps the currency', function (): void {
    $bitcoin = new Currency('BTC', 8);

    expect(Money::of('1', $bitcoin)->split(3)[0]->toString())->toBe('0.33333334 BTC');
});

it('splits into equal parts', function (): void {
    expect(amounts(Money::of('10.00', 'EUR')->split(3)))->toBe(['3.34', '3.33', '3.33'])
        ->and(amounts(Money::of('10.00', 'EUR')->split(1)))->toBe(['10.00']);
});

it('refuses ratios it cannot allocate by', function (array $ratios, string $message): void {
    expect(fn(): array => Money::of('10.00', 'EUR')->allocate(...$ratios))->toThrow(InvalidAllocation::class, $message);
})->with([
    [[], 'Allocate needs at least one ratio.'],
    [[1, -1], 'Ratios must be zero or positive, -1 given.'],
    [[0, 0], 'At least one ratio must be positive.'],
]);

it('refuses to split into fewer than one part', function (): void {
    expect(fn(): array => Money::of('10.00', 'EUR')->split(0))
        ->toThrow(InvalidAllocation::class, 'Split needs at least one part, 0 given.');
});

it('refuses amounts with digits beyond the minor unit', function (): void {
    expect(fn(): array => Money::of('10.005', 'EUR')->split(2))
        ->toThrow(InvalidAllocation::class, 'Round 10.005 EUR to the minor unit before allocating it.');
});

it('always adds up and is never more than a unit away from the exact share', function (int $seed): void {
    $random = new Randomizer(new Mt19937($seed));

    $amount = Money::ofMinor($random->getInt(-1_000_000_00, 1_000_000_00), 'EUR');
    $ratios = array_map(static fn(): int => $random->getInt(0, 100), range(1, $random->getInt(1, 12)));
    $ratios[] = $random->getInt(1, 100);
    $total = array_sum($ratios);

    $parts = $amount->allocate(...$ratios);
    $sum = array_reduce($parts, static fn(Money $sum, Money $part): Money => $sum->plus($part), Money::zero('EUR'));

    expect($parts)->toHaveCount(count($ratios))
        ->and($sum->isEqualTo($amount))->toBeTrue();

    foreach ($parts as $index => $part) {
        $exact = $amount->amount()->multipliedBy(Decimal::of($ratios[$index]))->dividedBy(Decimal::of($total), 10, RoundingMode::HalfUp);

        expect($part->isRounded())->toBeTrue()
            ->and($part->amount()->minus($exact)->abs()->isLessThan(Decimal::of('0.01')))->toBeTrue();
    }
})->with(range(1, 200));
