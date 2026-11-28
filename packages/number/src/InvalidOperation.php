<?php

declare(strict_types=1);

namespace Mezinn\Number;

use DomainException;

final class InvalidOperation extends DomainException implements NumberException
{
    public static function negativeScale(int $scale): self
    {
        return new self(sprintf('The scale must be zero or positive, %d given.', $scale));
    }

    public static function negativeExponent(int $exponent): self
    {
        return new self(sprintf('The exponent must be zero or positive, %d given.', $exponent));
    }

    public static function powerTooLarge(int $digits): self
    {
        return new self(sprintf('The power would have more than %d digits.', $digits));
    }

    public static function negativeSquareRoot(): self
    {
        return new self('Negative numbers have no real square root.');
    }

    public static function notAnInteger(string $value): self
    {
        return new self(sprintf('%s is not a whole number.', $value));
    }

    public static function integerOverflow(string $value): self
    {
        return new self(sprintf('%s does not fit a PHP integer.', $value));
    }
}
