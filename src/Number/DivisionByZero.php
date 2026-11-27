<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Number;

use DomainException;
use Mezinn\ExpressionCalculator\Exception\CalculatorException;

final class DivisionByZero extends DomainException implements CalculatorException
{
    public static function create(): self
    {
        return new self('Division by zero.');
    }
}
