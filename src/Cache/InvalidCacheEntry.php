<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Cache;

use Mezinn\ExpressionCalculator\Exception\CalculatorException;
use RuntimeException;
use Throwable;

/**
 * A cached tree cannot be read back: it was written by another version, belongs to another
 * expression, or is corrupt.
 */
final class InvalidCacheEntry extends RuntimeException implements CalculatorException
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self(sprintf('The cache entry is invalid: %s.', $reason), 0, $previous);
    }
}
