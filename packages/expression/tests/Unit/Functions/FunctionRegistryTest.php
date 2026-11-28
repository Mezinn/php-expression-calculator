<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Functions\ExpressionFunction;
use Mezinn\ExpressionCalculator\Functions\FunctionRegistry;
use Mezinn\ExpressionCalculator\Number\Decimal;

it('finds functions by name', function (): void {
    $abs = ExpressionFunction::fromClosure('abs', fn(Decimal $x): Decimal => $x->abs());
    $registry = FunctionRegistry::empty()->with($abs);

    expect($registry->get('abs'))->toBe($abs)
        ->and($registry->get('ABS'))->toBeNull()
        ->and($registry->get('round'))->toBeNull();
});

it('replaces a function of the same name and leaves the original registry alone', function (): void {
    $first = ExpressionFunction::fromClosure('f', fn(): bool => true);
    $second = ExpressionFunction::fromClosure('f', fn(): bool => false);
    $registry = FunctionRegistry::empty()->with($first);

    expect($registry->with($second)->get('f'))->toBe($second)
        ->and($registry->get('f'))->toBe($first);
});

it('lists the names in order', function (): void {
    $registry = FunctionRegistry::empty()
        ->with(ExpressionFunction::fromClosure('min', fn(): bool => true))
        ->with(ExpressionFunction::fromClosure('abs', fn(): bool => true))
        ->with(ExpressionFunction::fromClosure('max', fn(): bool => true));

    expect($registry->names())->toBe(['abs', 'max', 'min']);
});
