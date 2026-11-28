<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Benchmarks;

use Mezinn\Number\Decimal;
use Mezinn\Number\RoundingMode;
use PhpBench\Attributes\Subject;

/**
 * The invoice formula written by hand with Decimal, as the floor for what the evaluator can do.
 */
final class DecimalBench
{
    #[Subject]
    public function invoiceByHand(): void
    {
        $numbers = Expressions::numbers();

        Decimal::of($numbers['price'])
            ->multipliedBy(Decimal::of($numbers['qty']))
            ->multipliedBy(Decimal::one()->plus(Decimal::of($numbers['vat'])))
            ->minus(Decimal::of($numbers['discount']))
            ->toScale(2, RoundingMode::HalfUp);
    }
}
