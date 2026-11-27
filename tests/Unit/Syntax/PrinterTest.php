<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Syntax\Ast\BinaryOperation;
use Mezinn\ExpressionCalculator\Syntax\Ast\BinaryOperator;
use Mezinn\ExpressionCalculator\Syntax\Ast\NumberLiteral;
use Mezinn\ExpressionCalculator\Syntax\Parser;
use Mezinn\ExpressionCalculator\Syntax\Printer;
use Mezinn\ExpressionCalculator\Syntax\Span;
use Mezinn\ExpressionCalculator\Tests\Support\RandomTree;
use Mezinn\ExpressionCalculator\Tests\Support\SExpression;

it('prints expressions in canonical form', function (string $expression, string $canonical): void {
    expect((new Printer())->print(Parser::parse($expression)))->toBe($canonical);
})->with([
    ['(price*qty)*(1+vat)-discount', 'price * qty * (1 + vat) - discount'],
    ['1 - (2 - 3)', '1 - (2 - 3)'],
    ['(1 - 2) - 3', '1 - 2 - 3'],
    ['2 ^ (3 ^ 2)', '2 ^ 3 ^ 2'],
    ['(2 ^ 3) ^ 2', '(2 ^ 3) ^ 2'],
    ['-(2 ^ 2)', '-2 ^ 2'],
    ['(-2) ^ 2', '(-2) ^ 2'],
    ['-(a + b)', '-(a + b)'],
    ['- -a', '--a'],
    ['a && b || !c', 'a and b or not c'],
    ['!(a || b)', 'not (a or b)'],
    ['(a < b) == (c >= d)', 'a < b == c >= d'],
    ['(a == b) != c', '(a == b) != c'],
    ['a == (not b)', 'a == (not b)'],
    ['(a ? b : c) ? d : (e ? f : g)', '(a ? b : c) ? d : e ? f : g'],
    ['(a ? b : c) + 1', '(a ? b : c) + 1'],
    ['round( price*1.19 ,2 )', 'round(price * 1.19, 2)'],
    ['f()', 'f()'],
    ['007.50', '7.50'],
]);

it('parenthesises negative numbers that are operands', function (): void {
    $span = new Span(0, 0);
    $tree = new BinaryOperation(BinaryOperator::Power, new NumberLiteral(Decimal::of('-2'), $span), new NumberLiteral(Decimal::of('-3'), $span), $span);

    expect((new Printer())->print($tree))->toBe('(-2) ^ (-3)');
});

it('prints what parses back to the same tree', function (int $seed): void {
    $tree = (new RandomTree($seed))->node();
    $printed = (new Printer())->print($tree);

    expect(SExpression::of(Parser::parse($printed)))->toBe(SExpression::of($tree));
})->with(range(1, 500));
