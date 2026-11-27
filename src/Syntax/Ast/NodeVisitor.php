<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax\Ast;

/**
 * One method per kind of node, so adding a node breaks every visitor until it handles it.
 *
 * @template-covariant T
 */
interface NodeVisitor
{
    /**
     * @return T
     */
    public function visitNumber(NumberLiteral $node): mixed;

    /**
     * @return T
     */
    public function visitBoolean(BooleanLiteral $node): mixed;

    /**
     * @return T
     */
    public function visitVariable(Variable $node): mixed;

    /**
     * @return T
     */
    public function visitUnary(UnaryOperation $node): mixed;

    /**
     * @return T
     */
    public function visitBinary(BinaryOperation $node): mixed;

    /**
     * @return T
     */
    public function visitConditional(Conditional $node): mixed;

    /**
     * @return T
     */
    public function visitCall(FunctionCall $node): mixed;
}
