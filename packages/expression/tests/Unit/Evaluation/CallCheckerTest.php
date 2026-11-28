<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Evaluation\CallChecker;
use Mezinn\ExpressionCalculator\Evaluation\UnknownFunction;
use Mezinn\ExpressionCalculator\Evaluation\WrongArgumentCount;
use Mezinn\ExpressionCalculator\Functions\Builtins;
use Mezinn\ExpressionCalculator\Syntax\Parser;

it('finds calls wherever they are', function (string $expression): void {
    expect(fn(): mixed => (new CallChecker($expression, Builtins::registry()))->check(Parser::parse($expression)))
        ->toThrow(UnknownFunction::class, 'Unknown function nope()');
})->with([
    'top level' => ['nope()'],
    'operand' => ['1 + nope()'],
    'unary' => ['-nope()'],
    'condition' => ['nope() ? 1 : 2'],
    'then' => ['true ? nope() : 2'],
    'else' => ['false ? 1 : nope()'],
    'argument' => ['round(abs(nope()))'],
]);

it('checks the number of arguments of nested calls', function (): void {
    expect(fn(): mixed => (new CallChecker('round(abs(1, 2))', Builtins::registry()))->check(Parser::parse('round(abs(1, 2))')))
        ->toThrow(WrongArgumentCount::class, 'abs() takes exactly 1 argument, 2 given at column 7.');
});

it('accepts expressions without problems', function (string $expression): void {
    (new CallChecker($expression, Builtins::registry()))->check(Parser::parse($expression));

    expect(true)->toBeTrue();
})->with(['1', 'true', 'x', 'not x', 'a and b ? round(c, 2) : max(d, e, f)']);
