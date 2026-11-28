<?php

declare(strict_types=1);

use Mezinn\Number\Engine\BcMathCalculator;
use Mezinn\Number\Engine\Calculators;
use Mezinn\Number\Engine\GmpCalculator;
use Mezinn\Number\Engine\NativeCalculator;

afterEach(function (): void {
    Calculators::use(null);
});

it('picks the fastest calculator this PHP can run', function (): void {
    $expected = match (true) {
        extension_loaded('gmp') => GmpCalculator::class,
        extension_loaded('bcmath') => BcMathCalculator::class,
        default => NativeCalculator::class,
    };

    expect(Calculators::fastest())->toBeInstanceOf($expected)
        ->and(Calculators::current())->toBeInstanceOf($expected);
});

it('keeps the calculator it picked', function (): void {
    expect(Calculators::current())->toBe(Calculators::current());
});

it('uses the calculator it is given until reset', function (): void {
    $native = new NativeCalculator();

    Calculators::use($native);
    expect(Calculators::current())->toBe($native);

    Calculators::use(null);
    expect(Calculators::current())->toBeInstanceOf(Calculators::fastest()::class);
});
