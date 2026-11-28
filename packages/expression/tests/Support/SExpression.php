<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Tests\Support;

use Mezinn\ExpressionCalculator\Syntax\Ast\BinaryOperation;
use Mezinn\ExpressionCalculator\Syntax\Ast\BooleanLiteral;
use Mezinn\ExpressionCalculator\Syntax\Ast\Conditional;
use Mezinn\ExpressionCalculator\Syntax\Ast\FunctionCall;
use Mezinn\ExpressionCalculator\Syntax\Ast\Node;
use Mezinn\ExpressionCalculator\Syntax\Ast\NodeVisitor;
use Mezinn\ExpressionCalculator\Syntax\Ast\NumberLiteral;
use Mezinn\ExpressionCalculator\Syntax\Ast\UnaryOperation;
use Mezinn\ExpressionCalculator\Syntax\Ast\Variable;
use Mezinn\ExpressionCalculator\Syntax\Parser;

/**
 * Writes a tree as an S-expression, so tests can state its exact shape: (+ 1 (* 2 3)).
 *
 * @implements NodeVisitor<string>
 */
final class SExpression implements NodeVisitor
{
    public static function of(Node $node): string
    {
        return $node->accept(new self());
    }

    public static function parse(string $expression): string
    {
        return self::of(Parser::parse($expression));
    }

    public function visitNumber(NumberLiteral $node): string
    {
        return $node->value->toString();
    }

    public function visitBoolean(BooleanLiteral $node): string
    {
        return $node->value ? 'true' : 'false';
    }

    public function visitVariable(Variable $node): string
    {
        return $node->name;
    }

    public function visitUnary(UnaryOperation $node): string
    {
        return sprintf('(%s %s)', $node->operator->symbol(), $node->operand->accept($this));
    }

    public function visitBinary(BinaryOperation $node): string
    {
        return sprintf('(%s %s %s)', $node->operator->symbol(), $node->left->accept($this), $node->right->accept($this));
    }

    public function visitConditional(Conditional $node): string
    {
        return sprintf('(? %s %s %s)', $node->condition->accept($this), $node->then->accept($this), $node->else->accept($this));
    }

    public function visitCall(FunctionCall $node): string
    {
        return sprintf('(%s)', implode(' ', [$node->name . '()', ...array_map(fn(Node $argument): string => $argument->accept($this), $node->arguments)]));
    }
}
