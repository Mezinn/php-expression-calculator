<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Money;

use InvalidArgumentException;
use Mezinn\ExpressionCalculator\Exception\CalculatorException;

final class InvalidAllocation extends InvalidArgumentException implements CalculatorException
{
    public static function noRatios(): self
    {
        return new self('Allocate needs at least one ratio.');
    }

    public static function negativeRatio(int $ratio): self
    {
        return new self(sprintf('Ratios must be zero or positive, %d given.', $ratio));
    }

    public static function zeroRatios(): self
    {
        return new self('At least one ratio must be positive.');
    }

    public static function noParts(int $parts): self
    {
        return new self(sprintf('Split needs at least one part, %d given.', $parts));
    }

    public static function unrounded(Money $money): self
    {
        return new self(sprintf('Round %s to the minor unit before allocating it.', $money->toString()));
    }
}
