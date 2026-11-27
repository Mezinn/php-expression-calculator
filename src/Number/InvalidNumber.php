<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Number;

use InvalidArgumentException;
use Mezinn\ExpressionCalculator\Exception\CalculatorException;

final class InvalidNumber extends InvalidArgumentException implements CalculatorException
{
    private const int EXCERPT_LENGTH = 40;

    public static function fromString(string $value): self
    {
        return new self(sprintf('"%s" is not a decimal number.', self::excerpt($value)));
    }

    public static function tooManyDigits(int $limit): self
    {
        return new self(sprintf('Numbers may have at most %d digits.', $limit));
    }

    /**
     * Keeps untrusted input out of logs in a readable, bounded form.
     */
    private static function excerpt(string $value): string
    {
        $excerpt = mb_strlen($value) > self::EXCERPT_LENGTH
            ? mb_substr($value, 0, self::EXCERPT_LENGTH) . '…'
            : $value;

        return addcslashes($excerpt, "\0..\37\"\\");
    }
}
