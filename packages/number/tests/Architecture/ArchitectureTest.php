<?php

declare(strict_types=1);

use Mezinn\Number\Decimal;
use Mezinn\Number\Integer;
use Mezinn\Number\MathContext;

arch('numbers depend on nothing but PHP')
    ->expect('Mezinn\Number')
    ->not->toUse(['Mezinn\Money', 'Mezinn\ExpressionCalculator', 'Brick'])
    ->ignoring('Mezinn\Number\Tests');

arch('numbers are immutable')
    ->expect([Integer::class, Decimal::class, MathContext::class])
    ->toBeReadonly();

arch('calculators are immutable')
    ->expect('Mezinn\Number\Engine')
    ->classes()
    ->toBeReadonly()
    ->ignoring(['Mezinn\Number\Engine\Calculators', 'Mezinn\Number\Engine\UnsupportedPlatform']);
