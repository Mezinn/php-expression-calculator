<?php

declare(strict_types=1);

namespace Mezinn\Money;

use DomainException;

final class CurrencyMismatch extends DomainException implements MoneyException
{
    public static function between(Currency $left, Currency $right): self
    {
        if ($left->code === $right->code) {
            return new self(sprintf(
                'Cannot mix %s with %d and with %d fraction digits.',
                $left->code,
                $left->fractionDigits,
                $right->fractionDigits,
            ));
        }

        return new self(sprintf('Cannot mix %s and %s.', $left->code, $right->code));
    }
}
