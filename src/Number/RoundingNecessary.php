<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Number;

use DomainException;
use Mezinn\ExpressionCalculator\Exception\CalculatorException;

final class RoundingNecessary extends DomainException implements CalculatorException
{
    public static function forScale(int $scale): self
    {
        return new self(sprintf(
            'The result needs more than %d decimal %s; pass a rounding mode other than Unnecessary.',
            $scale,
            $scale === 1 ? 'place' : 'places',
        ));
    }
}
