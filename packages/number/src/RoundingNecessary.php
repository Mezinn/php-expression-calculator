<?php

declare(strict_types=1);

namespace Mezinn\Number;

use DomainException;

final class RoundingNecessary extends DomainException implements NumberException
{
    public static function inexact(): self
    {
        return new self('The result is inexact, and the rounding mode is Unnecessary.');
    }

    public static function forScale(int $scale): self
    {
        return new self(sprintf(
            'The result needs more than %d decimal %s; pass a rounding mode other than Unnecessary.',
            $scale,
            $scale === 1 ? 'place' : 'places',
        ));
    }

    public static function fraction(string $value): self
    {
        return new self(sprintf('%s has a fractional part; pass a rounding mode other than Unnecessary.', $value));
    }

    public static function notWhole(): self
    {
        return new self('The quotient is not a whole number; pass a rounding mode other than Unnecessary.');
    }
}
