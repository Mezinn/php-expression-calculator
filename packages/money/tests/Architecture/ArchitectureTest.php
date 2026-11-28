<?php

declare(strict_types=1);

use Mezinn\Money\Currency;
use Mezinn\Money\Money;

arch('money depends on numbers and nothing else')
    ->expect('Mezinn\Money')
    ->not->toUse(['Mezinn\ExpressionCalculator', 'Mezinn\Number\Engine'])
    ->ignoring('Mezinn\Money\Tests');

arch('money is immutable')
    ->expect([Currency::class, Money::class])
    ->toBeReadonly();
