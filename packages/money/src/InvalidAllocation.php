<?php

declare(strict_types=1);

namespace Mezinn\Money;

use InvalidArgumentException;

final class InvalidAllocation extends InvalidArgumentException implements MoneyException
{
    public static function noRatios(): self
    {
        return new self('Allocation needs at least one ratio.');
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
        return new self(sprintf('Splitting needs at least one part, %d given.', $parts));
    }

    public static function unrounded(Money $money): self
    {
        return new self(sprintf('Round %s to the minor unit before allocating it.', $money->toString()));
    }
}
