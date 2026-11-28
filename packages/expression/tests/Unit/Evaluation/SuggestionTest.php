<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Evaluation\Suggestion;

it('suggests the closest name when it is close enough', function (string $name, array $candidates, ?string $hint): void {
    expect(Suggestion::hint($name, $candidates))->toBe($hint);
})->with([
    ['qyt', ['price', 'qty'], 'Did you mean "qty"?'],
    ['rond', ['abs', 'round', 'sqrt'], 'Did you mean "round"?'],
    ['Price', ['price'], 'Did you mean "price"?'],
    ['discont', ['discount', 'total'], 'Did you mean "discount"?'],
    ['x', ['y'], null],
    ['total', ['price', 'qty'], null],
    ['vat', [], null],
]);
