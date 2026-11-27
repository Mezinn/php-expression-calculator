<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Evaluation;

use Mezinn\ExpressionCalculator\Functions\FunctionRegistry;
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
 * Checks every call in a tree, including those in branches that may never run, so that a
 * misspelt function fails when the expression is compiled rather than on the one order that
 * takes the rare branch.
 *
 * @implements NodeVisitor<null>
 */
final readonly class CallChecker implements NodeVisitor
{
    public function __construct(
        private string $expression,
        private FunctionRegistry $functions,
    ) {}

    /**
     * @throws UnknownFunction
     * @throws WrongArgumentCount
     */
    public function check(Node $tree): void
    {
        $tree->accept($this);
    }

    public function visitNumber(NumberLiteral $node): null
    {
        return null;
    }

    public function visitBoolean(BooleanLiteral $node): null
    {
        return null;
    }

    public function visitVariable(Variable $node): null
    {
        return null;
    }

    public function visitUnary(UnaryOperation $node): null
    {
        return $node->operand->accept($this);
    }

    public function visitBinary(BinaryOperation $node): null
    {
        $node->left->accept($this);

        return $node->right->accept($this);
    }

    public function visitConditional(Conditional $node): null
    {
        $node->condition->accept($this);
        $node->then->accept($this);

        return $node->else->accept($this);
    }

    public function visitCall(FunctionCall $node): null
    {
        $function = $this->functions->get($node->name)
            ?? throw UnknownFunction::at($this->expression, $node, $this->functions->names());

        if (! $function->acceptsArgumentCount(count($node->arguments))) {
            throw WrongArgumentCount::at($this->expression, $node, $function);
        }

        foreach ($node->arguments as $argument) {
            $argument->accept($this);
        }

        return null;
    }
}
