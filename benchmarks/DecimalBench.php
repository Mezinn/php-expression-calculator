<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Benchmarks;

use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Number\RoundingMode;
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
            ->multipliedBy($numbers['qty'])
            ->multipliedBy(Decimal::one()->plus($numbers['vat']))
            ->minus($numbers['discount'])
            ->toScale(2, RoundingMode::HalfUp);
    }
}
