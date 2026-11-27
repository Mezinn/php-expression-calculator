<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Syntax\Parser;
use Mezinn\ExpressionCalculator\Syntax\VariableNames;

it('lists every variable once, sorted', function (string $expression, array $names): void {
    expect(VariableNames::of(Parser::parse($expression)))->toBe($names);
})->with([
    ['1 + 2', []],
    ['true or false', []],
    ['price', ['price']],
    ['b + a * b', ['a', 'b']],
    ['-x > 0 and not flag', ['flag', 'x']],
    ['cond ? yes : no', ['cond', 'no', 'yes']],
    ['round(price * qty, places) + max()', ['places', 'price', 'qty']],
    ['round(price)', ['price']],
]);
