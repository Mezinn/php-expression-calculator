<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Money;

use InvalidArgumentException;
use Mezinn\ExpressionCalculator\Exception\CalculatorException;

final class InvalidCurrency extends InvalidArgumentException implements CalculatorException
{
    public static function unknownCode(string $code): self
    {
        return new self(sprintf(
            '"%s" is not an ISO 4217 currency; create a Currency with its fraction digits to use it anyway.',
            self::excerpt($code),
        ));
    }

    public static function malformedCode(string $code): self
    {
        return new self(sprintf(
            '"%s" is not a currency code; use 3 to 10 capital letters or digits, starting with a letter.',
            self::excerpt($code),
        ));
    }

    public static function fractionDigits(int $digits, int $limit): self
    {
        return new self(sprintf('A currency may have 0 to %d fraction digits, %d given.', $limit, $digits));
    }

    private static function excerpt(string $code): string
    {
        return addcslashes(mb_substr($code, 0, 20), "\0..\37\"\\");
    }
}
