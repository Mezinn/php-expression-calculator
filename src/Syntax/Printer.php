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
use Mezinn\ExpressionCalculator\Syntax\Ast\Precedence;
use Mezinn\ExpressionCalculator\Syntax\Ast\UnaryOperation;
use Mezinn\ExpressionCalculator\Syntax\Ast\UnaryOperator;
use Mezinn\ExpressionCalculator\Syntax\Ast\Variable;

/**
 * Writes a tree back as an expression in canonical form: single spaces around binary
 * operators, "and", "or" and "not" as words, and only the parentheses the meaning needs.
 * Parsing the output gives the same tree.
 *
 * @implements NodeVisitor<string>
 */
final readonly class Printer implements NodeVisitor
{
    /**
     * Binds tighter than any operator: numbers, names, calls and parenthesised expressions.
     */
    private const int ATOM = Precedence::Power->value + 1;

    public function print(Node $node): string
    {
        return $node->accept($this);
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
        $precedence = self::precedence($node);

        return match ($node->operator) {
            UnaryOperator::Not => 'not ' . $this->operand($node->operand, $precedence),
            UnaryOperator::Negate, UnaryOperator::Identity => $node->operator->symbol() . $this->operand($node->operand, $precedence),
        };
    }

    public function visitBinary(BinaryOperation $node): string
    {
        $operator = $node->operator;
        $precedence = $operator->precedence()->value;

        // An operand of the same precedence needs parentheses on the side the operator does not
        // group from, and on both sides of comparisons, which do not group at all.
        $left = $operator->isRightAssociative() || ! $operator->isChainable() ? $precedence + 1 : $precedence;
        $right = $operator->isRightAssociative() ? $precedence : $precedence + 1;

        return sprintf('%s %s %s', $this->operand($node->left, $left), $operator->symbol(), $this->operand($node->right, $right));
    }

    public function visitConditional(Conditional $node): string
    {
        $precedence = Precedence::Conditional->value;

        return sprintf(
            '%s ? %s : %s',
            $this->operand($node->condition, $precedence + 1),
            $node->then->accept($this),
            $this->operand($node->else, $precedence),
        );
    }

    public function visitCall(FunctionCall $node): string
    {
        return sprintf('%s(%s)', $node->name, implode(', ', array_map(fn(Node $argument): string => $argument->accept($this), $node->arguments)));
    }

    /**
     * Prints $node, in parentheses unless it binds at least as tightly as $minimum.
     */
    private function operand(Node $node, int $minimum): string
    {
        $printed = $node->accept($this);

        return self::precedence($node) < $minimum ? "({$printed})" : $printed;
    }

    private static function precedence(Node $node): int
    {
        return match (true) {
            $node instanceof BinaryOperation => $node->operator->precedence()->value,
            $node instanceof Conditional => Precedence::Conditional->value,
            $node instanceof UnaryOperation => $node->operator === UnaryOperator::Not ? Precedence::Not->value : Precedence::Prefix->value,
            // The parser never produces negative literals, but a tree built by hand may have them.
            $node instanceof NumberLiteral && $node->value->isNegative() => Precedence::Prefix->value,
            default => self::ATOM,
        };
    }
}
