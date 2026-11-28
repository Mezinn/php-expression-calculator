<?php

declare(strict_types=1);

namespace Mezinn\Number\Engine;

use LogicException;

/**
 * Narrows a result to numeric-string for static analysis, since neither the GMP functions nor
 * string concatenation declare that type.
 *
 * @internal
 */
final readonly class NumericString
{
    /**
     * @return numeric-string
     */
    public static function of(string $value): string
    {
        return is_numeric($value) ? $value : throw new LogicException(sprintf('"%s" is not a number.', $value));
    }
}
