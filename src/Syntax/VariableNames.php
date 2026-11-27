<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax;

use Mezinn\ExpressionCalculator\Syntax\Ast\BinaryOperation;
use Mezinn\ExpressionCalculator\Syntax\Ast\BooleanLiteral;
use Mezinn\ExpressionCalculator\Syntax\Ast\Conditional;
use Mezinn\ExpressionCalculator\Syntax\Ast\FunctionCall;
use Mezinn\ExpressionCalculator\Syntax\Ast\Node;
use Mezinn\ExpressionCalculator\Syntax\Ast\NodeVisitor;
use Mezinn\ExpressionCalculator\Syntax\Ast\NumberLiteral;
use Mezinn\ExpressionCalculator\Syntax\Ast\UnaryOperation;
use Mezinn\ExpressionCalculator\Syntax\Ast\Variable;

/**
 * The names of the variables a tree refers to.
 *
 * @implements NodeVisitor<list<string>>
 */
final readonly class VariableNames implements NodeVisitor
{
    /**
     * @return list<string> each name once, sorted
     */
    public static function of(Node $tree): array
    {
        $names = array_values(array_unique($tree->accept(new self())));
        sort($names);

        return $names;
    }

    public function visitNumber(NumberLiteral $node): array
    {
        return [];
    }

    public function visitBoolean(BooleanLiteral $node): array
    {
        return [];
    }

    public function visitVariable(Variable $node): array
    {
        return [$node->name];
    }

    public function visitUnary(UnaryOperation $node): array
    {
        return $node->operand->accept($this);
    }

    public function visitBinary(BinaryOperation $node): array
    {
        return [...$node->left->accept($this), ...$node->right->accept($this)];
    }

    public function visitConditional(Conditional $node): array
    {
        return [...$node->condition->accept($this), ...$node->then->accept($this), ...$node->else->accept($this)];
    }

    public function visitCall(FunctionCall $node): array
    {
        return array_merge([], ...array_map(fn(Node $argument): array => $argument->accept($this), $node->arguments));
    }
}
