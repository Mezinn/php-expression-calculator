<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Syntax\Ast\BinaryOperation;
use Mezinn\ExpressionCalculator\Syntax\Ast\FunctionCall;
use Mezinn\ExpressionCalculator\Syntax\Ast\Node;
use Mezinn\ExpressionCalculator\Syntax\Parser;
use Mezinn\ExpressionCalculator\Syntax\Span;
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

describe('comparisons and logic', function (): void {
    it('parses booleans, comparisons and logical operators', function (string $expression, string $tree): void {
        expect(SExpression::parse($expression))->toBe($tree);
    })->with([
        ['true', 'true'],
        ['false', 'false'],
        ['total >= 100', '(>= total 100)'],
        ['a + 1 < b * 2', '(< (+ a 1) (* b 2))'],
        ['a == b', '(== a b)'],
        ['a != b', '(!= a b)'],
        ['a <= b', '(<= a b)'],
        ['a > b', '(> a b)'],
        ['a < b == c > d', '(== (< a b) (> c d))'],
        ['a and b or c and d', '(or (and a b) (and c d))'],
        ['a && b || c', '(or (and a b) c)'],
        ['a or b or c', '(or (or a b) c)'],
        ['a < b and b < c', '(and (< a b) (< b c))'],
    ]);

    it('binds "not" looser than comparisons and tighter than "and"', function (string $expression, string $tree): void {
        expect(SExpression::parse($expression))->toBe($tree);
    })->with([
        ['not a', '(not a)'],
        ['!a', '(not a)'],
        ['not total > 100', '(not (> total 100))'],
        ['not a == b', '(not (== a b))'],
        ['not a and b', '(and (not a) b)'],
        ['a and not b', '(and a (not b))'],
        ['a or not b and c', '(or a (and (not b) c))'],
        ['not not a', '(not (not a))'],
        ['a == (not b)', '(== a (not b))'],
    ]);

    it('parses conditionals, grouping the else branch from the right', function (string $expression, string $tree): void {
        expect(SExpression::parse($expression))->toBe($tree);
    })->with([
        ['total > 100 ? total * 0.9 : total', '(? (> total 100) (* total 0.9) total)'],
        ['a ? b : c ? d : e', '(? a b (? c d e))'],
        ['a ? b ? c : d : e', '(? a (? b c d) e)'],
        ['a or b ? c : d', '(? (or a b) c d)'],
        ['a ? b : c + 1', '(? a b (+ c 1))'],
        ['(a ? b : c) + 1', '(+ (? a b c) 1)'],
        ['-(a ? b : c)', '(- (? a b c))'],
    ]);
});

describe('function calls', function (): void {
    it('parses calls with any number of arguments', function (string $expression, string $tree): void {
        expect(SExpression::parse($expression))->toBe($tree);
    })->with([
        ['pi()', '(pi())'],
        ['abs(x)', '(abs() x)'],
        ['round(price * 1.19, 2)', '(round() (* price 1.19) 2)'],
        ['max(a, b, c, d)', '(max() a b c d)'],
        ['max(min(a, b), c)', '(max() (min() a b) c)'],
        ['f(a ? b : c, not d)', '(f() (? a b c) (not d))'],
        ['round (x)', '(round() x)'],
        ['-abs(x) ^ 2', '(- (^ (abs() x) 2))'],
        ['a * f(b) + 1', '(+ (* a (f() b)) 1)'],
    ]);

    it('tells a call from a variable by the parenthesis', function (): void {
        expect(SExpression::parse('round + round(round)'))->toBe('(+ round (round() round))');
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
        expect(Parser::parse(' -(x) ')->span())->toEqual(new Span(1, 5));
    });

    it('covers conditionals from the condition to the else branch', function (): void {
        expect(Parser::parse('(a) ? b : (c)')->span())->toEqual(new Span(0, 13));
    });

    it('covers calls from the name to the closing parenthesis', function (): void {
        $node = Parser::parse('1 + max(a, b)');
        assert($node instanceof BinaryOperation && $node->right instanceof FunctionCall);

        expect($node->right->span())->toEqual(new Span(4, 13))
            ->and($node->right->nameSpan())->toEqual(new Span(4, 7));
    });

});

describe('syntax errors', function (): void {
    it('reports where the expression goes wrong', function (string $expression, string $message, int $column): void {
        expectSyntaxError($expression, $message, $column);
    })->with([
        'empty' => ['', 'The expression is empty at column 1.', 1],
        'blank' => ['   ', 'The expression is empty at column 1.', 1],
        'missing operand' => ['(price * ) + 1', 'Expected a number, a name, true, false or "(" but found ")" at column 10.', 10],
        'dangling operator' => ['price *', 'Expected a number, a name, true, false or "(" but found the end of the expression at column 8.', 8],
        'two operators' => ['1 + * 2', 'Expected a number, a name, true, false or "(" but found "*" at column 5.', 5],
        'missing operator' => ['price qty', 'Expected an operator or the end of the expression but found "qty" at column 7.', 7],
        'extra parenthesis' => ['(a + b))', 'Expected an operator or the end of the expression but found ")" at column 8.', 8],
        'unclosed parenthesis' => ['(a + (b * c)', 'Expected ")" to close the "(" at column 1 but found the end of the expression at column 13.', 13],
        'chained comparison' => ['a < b < c', 'Unexpected "<" after a comparison at column 7. Comparisons do not chain; join them with "and", as in a < b and b < c.', 7],
        'chained equality' => ['a == b != c', 'Unexpected "!=" after a comparison at column 8.', 8],
        'missing colon' => ['a ? b', 'Expected ":" for the "?" at column 3 but found the end of the expression at column 6.', 6],
        'missing else' => ['a ? b :', 'Expected a number, a name, true, false or "(" but found the end of the expression at column 8.', 8],
        'not after a tight operator' => ['a == not b', 'Unexpected "not" after an operator that binds more tightly at column 6. Put the negation in parentheses.', 6],
        'not after arithmetic' => ['1 + !a', 'Unexpected "!" after an operator that binds more tightly at column 5.', 5],
        'unclosed call' => ['max(a, b', 'Expected "," or ")" in the call to max() but found the end of the expression at column 9.', 9],
        'missing comma' => ['max(a b)', 'Expected "," or ")" in the call to max() but found "b" at column 7.', 7],
        'trailing comma' => ['max(a,)', 'Expected a number, a name, true, false or "(" but found ")" at column 7.', 7],
        'too many digits' => [str_repeat('9', 1001), 'Numbers may have at most 1000 digits at column 1.', 1],
    ]);

    it('limits nesting', function (string $expression, int $column): void {
        expectSyntaxError($expression, 'The expression is nested more than 100 levels deep', $column);
    })->with([
        'parentheses' => [str_repeat('(', 101) . '1' . str_repeat(')', 101), 101],
        'unary operators' => [str_repeat('-', 101) . '1', 101],
        'powers' => [str_repeat('2 ^ ', 100) . '2', 401],
        'conditionals' => [str_repeat('a ? b : ', 100) . 'c', 797],
    ]);

    it('allows nesting up to the limit', function (): void {
        expect(Parser::parse(str_repeat('(', 99) . '1' . str_repeat(')', 99)))->toBeInstanceOf(Node::class)
            ->and(Parser::parse(implode(' + ', range(1, 1000))))->toBeInstanceOf(Node::class);
    });
});
