<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Syntax\Ast\BinaryOperation;
use Mezinn\ExpressionCalculator\Syntax\Ast\BinaryOperator;
use Mezinn\ExpressionCalculator\Syntax\Ast\BooleanLiteral;
use Mezinn\ExpressionCalculator\Syntax\Ast\Conditional;
use Mezinn\ExpressionCalculator\Syntax\Ast\FunctionCall;
use Mezinn\ExpressionCalculator\Syntax\Ast\Node;
use Mezinn\ExpressionCalculator\Syntax\Ast\NodeVisitor;
use Mezinn\ExpressionCalculator\Syntax\Ast\NumberLiteral;
use Mezinn\ExpressionCalculator\Syntax\Ast\Precedence;
use Mezinn\ExpressionCalculator\Syntax\Ast\UnaryOperation;
use Mezinn\ExpressionCalculator\Syntax\Ast\UnaryOperator;
use Mezinn\ExpressionCalculator\Syntax\Ast\Variable;
use Mezinn\ExpressionCalculator\Syntax\Span;

it('dispatches every node to its visitor method', function (Node $node, string $expected): void {
    /** @implements NodeVisitor<string> */
    $visitor = new class implements NodeVisitor {
        public function visitNumber(NumberLiteral $node): string
        {
            return 'number ' . $node->value;
        }

        public function visitBoolean(BooleanLiteral $node): string
        {
            return 'boolean ' . ($node->value ? 'true' : 'false');
        }

        public function visitVariable(Variable $node): string
        {
            return 'variable ' . $node->name;
        }

        public function visitUnary(UnaryOperation $node): string
        {
            return 'unary ' . $node->operator->symbol();
        }

        public function visitBinary(BinaryOperation $node): string
        {
            return 'binary ' . $node->operator->symbol();
        }

        public function visitConditional(Conditional $node): string
        {
            return 'conditional';
        }

        public function visitCall(FunctionCall $node): string
        {
            return 'call ' . $node->name . '/' . count($node->arguments);
        }
    };

    expect($node->accept($visitor))->toBe($expected);
})->with(function (): iterable {
    $span = new Span(0, 1);
    $one = new NumberLiteral(Decimal::one(), $span);

    yield [$one, 'number 1'];
    yield [new BooleanLiteral(false, $span), 'boolean false'];
    yield [new Variable('price', $span), 'variable price'];
    yield [new UnaryOperation(UnaryOperator::Not, $one, $span), 'unary not'];
    yield [new BinaryOperation(BinaryOperator::LessOrEqual, $one, $one, $span), 'binary <='];
    yield [new Conditional($one, $one, $one, $span), 'conditional'];
    yield [new FunctionCall('max', [$one, $one], $span), 'call max/2'];
});

it('knows where the name of a call is', function (): void {
    $call = new FunctionCall('round', [], new Span(4, 15));

    expect($call->nameSpan())->toEqual(new Span(4, 9));
});

it('spans from the first to the last part', function (): void {
    expect(Span::covering(new Span(2, 5), new Span(8, 11)))->toEqual(new Span(2, 11))
        ->and((new Span(2, 11))->length())->toBe(9);
});

it('orders operators from loosest to tightest', function (): void {
    $order = array_map(
        static fn(BinaryOperator $operator): int => $operator->precedence()->value,
        [BinaryOperator::Or, BinaryOperator::And, BinaryOperator::Equal, BinaryOperator::Less, BinaryOperator::Add, BinaryOperator::Multiply, BinaryOperator::Power],
    );

    expect($order)->toBe([2, 3, 5, 6, 7, 8, 10])
        ->and(Precedence::Prefix->isLooserThan(Precedence::Power))->toBeTrue()
        ->and(Precedence::Conditional->isLooserThan(Precedence::Or))->toBeTrue()
        ->and(Precedence::Not->isLooserThan(Precedence::Equality))->toBeTrue()
        ->and(Precedence::Power->isLooserThan(Precedence::Power))->toBeFalse();
});

it('groups only powers from the right', function (BinaryOperator $operator): void {
    expect($operator->isRightAssociative())->toBe($operator === BinaryOperator::Power);
})->with(BinaryOperator::cases());

it('refuses to chain only comparisons', function (BinaryOperator $operator, bool $chainable): void {
    expect($operator->isChainable())->toBe($chainable);
})->with([
    [BinaryOperator::Add, true],
    [BinaryOperator::Power, true],
    [BinaryOperator::And, true],
    [BinaryOperator::Equal, false],
    [BinaryOperator::NotEqual, false],
    [BinaryOperator::Less, false],
    [BinaryOperator::GreaterOrEqual, false],
]);

it('has a distinct symbol for every operator', function (): void {
    $symbols = array_map(static fn(BinaryOperator $operator): string => $operator->symbol(), BinaryOperator::cases());

    expect(array_unique($symbols))->toHaveCount(count(BinaryOperator::cases()))
        ->and(array_map(static fn(UnaryOperator $operator): string => $operator->symbol(), UnaryOperator::cases()))
        ->toBe(['-', '+', 'not']);
});
