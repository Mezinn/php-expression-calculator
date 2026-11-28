<?php

declare(strict_types=1);

namespace Mezinn\Number;

use DomainException;

final class DivisionByZero extends DomainException implements NumberException
{
    public static function create(): self
    {
        return new self('Division by zero.');
    }
}
