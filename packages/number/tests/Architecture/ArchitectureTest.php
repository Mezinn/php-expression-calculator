<?php

declare(strict_types=1);

arch('numbers depend on nothing but PHP')
    ->expect('Mezinn\Number')
    ->not->toUse(['Mezinn\Money', 'Mezinn\ExpressionCalculator', 'Brick'])
    ->ignoring('Mezinn\Number\Tests');

arch('calculators are immutable')
    ->expect('Mezinn\Number\Engine')
    ->classes()
    ->toBeReadonly()
    ->ignoring(['Mezinn\Number\Engine\Calculators', 'Mezinn\Number\Engine\UnsupportedPlatform']);
