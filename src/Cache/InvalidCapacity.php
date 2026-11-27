<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Cache;

use InvalidArgumentException;
use Mezinn\ExpressionCalculator\Exception\CalculatorException;

final class InvalidCapacity extends InvalidArgumentException implements CalculatorException
{
    public static function of(int $capacity): self
    {
        return new self(sprintf('A cache must hold at least one expression, %d given.', $capacity));
    }
}
