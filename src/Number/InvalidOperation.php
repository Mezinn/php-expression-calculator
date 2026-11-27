<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Number;

use DomainException;
use Mezinn\ExpressionCalculator\Exception\CalculatorException;

final class InvalidOperation extends DomainException implements CalculatorException
{
    public static function negativeScale(int $scale): self
    {
        return new self(sprintf('The scale must be zero or positive, %d given.', $scale));
    }
}
