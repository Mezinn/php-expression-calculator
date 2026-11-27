<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Syntax\Ast\BinaryOperation;
use Mezinn\ExpressionCalculator\Syntax\Ast\Node;
use Mezinn\ExpressionCalculator\Syntax\Parser;
use Mezinn\ExpressionCalculator\Syntax\SyntaxError;
use Mezinn\ExpressionCalculator\Tests\Support\SExpression;

/**
 * Asserts that parsing fails with a message starting with $message, at $column.
 */
function expectSyntaxError(string $expression, string $message, int $column): void
{
    try {
        Parser::parse($expression);
    } catch (SyntaxError $error) {
        expect($error->getMessage())->toStartWith($message)
            ->and($error->column())->toBe($column);

        return;
    }

    throw new PHPUnit\Framework\AssertionFailedError("Parsed without a SyntaxError: {$expression}");
}

describe('arithmetic', function (): void {
    it('parses numbers and names', function (string $expression, string $tree): void {
        expect(SExpression::parse($expression))->toBe($tree);
    })->with([
        ['19.99', '19.99'],
        ['007', '7'],
        ['price', 'price'],
        ['(price)', 'price'],
        ['((((1))))', '1'],
    ]);

    it('respects operator precedence', function (string $expression, string $tree): void {
        expect(SExpression::parse($expression))->toBe($tree);
    })->with([
        ['1 + 2 * 3', '(+ 1 (* 2 3))'],
        ['1 * 2 + 3', '(+ (* 1 2) 3)'],
        ['(1 + 2) * 3', '(* (+ 1 2) 3)'],
        ['a - b / c % d', '(- a (% (/ b c) d))'],
        ['2 * 3 ^ 2', '(* 2 (^ 3 2))'],
        ['(price * qty) * (1 + vat) - discount', '(- (* (* price qty) (+ 1 vat)) discount)'],
    ]);

    it('groups from the left, powers from the right', function (string $expression, string $tree): void {
        expect(SExpression::parse($expression))->toBe($tree);
    })->with([
        ['1 - 2 - 3', '(- (- 1 2) 3)'],
        ['8 / 4 / 2', '(/ (/ 8 4) 2)'],
        ['7 % 4 % 2', '(% (% 7 4) 2)'],
        ['2 ^ 3 ^ 2', '(^ 2 (^ 3 2))'],
        ['(2 ^ 3) ^ 2', '(^ (^ 2 3) 2)'],
    ]);

    it('binds unary minus looser than powers and tighter than products', function (string $expression, string $tree): void {
        expect(SExpression::parse($expression))->toBe($tree);
    })->with([
        ['-2 ^ 2', '(- (^ 2 2))'],
        ['(-2) ^ 2', '(^ (- 2) 2)'],
        ['2 ^ -1', '(^ 2 (- 1))'],
        ['-a * b', '(* (- a) b)'],
        ['a * -b', '(* a (- b))'],
        ['- - a', '(- (- a))'],
        ['+a - -b', '(- (+ a) (- b))'],
        ['1 - -1', '(- 1 (- 1))'],
    ]);

    it('ignores whitespace and line breaks', function (): void {
        expect(SExpression::parse("  price\n\t* qty  "))->toBe('(* price qty)');
    });
});

describe('spans', function (): void {
    it('covers the parentheses around the operands', function (): void {
        $node = Parser::parse('(a + b) * c');
        assert($node instanceof BinaryOperation);

        expect([$node->span()->start, $node->span()->end])->toBe([0, 11])
            ->and([$node->left->span()->start, $node->left->span()->end])->toBe([1, 6])
            ->and([$node->right->span()->start, $node->right->span()->end])->toBe([10, 11]);
    });

    it('covers the operator of unary operations', function (): void {
        expect(Parser::parse(' -(x) ')->span())->toEqual(new Mezinn\ExpressionCalculator\Syntax\Span(1, 5));
    });
});

describe('syntax errors', function (): void {
    it('reports where the expression goes wrong', function (string $expression, string $message, int $column): void {
        expectSyntaxError($expression, $message, $column);
    })->with([
        'empty' => ['', 'The expression is empty at column 1.', 1],
        'blank' => ['   ', 'The expression is empty at column 1.', 1],
        'missing operand' => ['(price * ) + 1', 'Expected a number, a name or "(" but found ")" at column 10.', 10],
        'dangling operator' => ['price *', 'Expected a number, a name or "(" but found the end of the expression at column 8.', 8],
        'two operators' => ['1 + * 2', 'Expected a number, a name or "(" but found "*" at column 5.', 5],
        'missing operator' => ['price qty', 'Expected an operator or the end of the expression but found "qty" at column 7.', 7],
        'extra parenthesis' => ['(a + b))', 'Expected an operator or the end of the expression but found ")" at column 8.', 8],
        'unclosed parenthesis' => ['(a + (b * c)', 'Expected ")" to close the "(" at column 1 but found the end of the expression at column 13.', 13],
        'too many digits' => [str_repeat('9', 1001), 'Numbers may have at most 1000 digits at column 1.', 1],
    ]);

    it('limits nesting', function (string $expression): void {
        expectSyntaxError($expression, 'The expression is nested more than 100 levels deep', 101);
    })->with([
        'parentheses' => [str_repeat('(', 101) . '1' . str_repeat(')', 101)],
        'unary operators' => [str_repeat('-', 101) . '1'],
    ]);

    it('allows nesting up to the limit', function (): void {
        expect(Parser::parse(str_repeat('(', 99) . '1' . str_repeat(')', 99)))->toBeInstanceOf(Node::class)
            ->and(Parser::parse(implode(' + ', range(1, 1000))))->toBeInstanceOf(Node::class);
    });
});
