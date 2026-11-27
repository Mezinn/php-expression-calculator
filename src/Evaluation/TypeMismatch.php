<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Evaluation;

use Mezinn\ExpressionCalculator\Functions\InvalidArgument;
use Mezinn\ExpressionCalculator\Functions\Type;
use Mezinn\ExpressionCalculator\Money\Money;
use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Syntax\Ast\BinaryOperator;
use Mezinn\ExpressionCalculator\Syntax\Ast\Node;
use Mezinn\ExpressionCalculator\Syntax\Ast\UnaryOperator;
use Mezinn\ExpressionCalculator\Syntax\PointsAtSource;
use Mezinn\ExpressionCalculator\Syntax\SourceError;
use UnexpectedValueException;

/**
 * An operator, a condition or a function got a value of a type it does not work with.
 */
final class TypeMismatch extends UnexpectedValueException implements SourceError
{
    use PointsAtSource;

    public static function binary(string $expression, Node $node, BinaryOperator $operator, Decimal|Money|bool $left, Decimal|Money|bool $right): self
    {
        $mixesMoneyWithNumber = ($left instanceof Money && $right instanceof Decimal) || ($left instanceof Decimal && $right instanceof Money);

        return new self(
            sprintf('Cannot use "%s" with %s and %s', $operator->symbol(), Type::of($left)->phrase(), Type::of($right)->phrase()),
            $expression,
            $node->span(),
            hint: $mixesMoneyWithNumber ? 'Money adds to and compares with money only; numbers can multiply or divide it.' : null,
        );
    }

    public static function unary(string $expression, Node $node, UnaryOperator $operator, Decimal|Money|bool $operand): self
    {
        return new self(
            sprintf('Cannot use "%s" with %s', $operator->symbol(), Type::of($operand)->phrase()),
            $expression,
            $node->span(),
        );
    }

    /**
     * For operands that must be boolean: of "and", "or", and the condition of "?:".
     */
    public static function notBoolean(string $expression, Node $operand, string $role, Decimal|Money|bool $value): self
    {
        return new self(sprintf('%s must be a boolean, got %s', $role, Type::describe($value)), $expression, $operand->span());
    }

    public static function result(string $expression, Node $tree, Type $expected, Decimal|Money|bool $value): self
    {
        return new self(
            sprintf('Expected the expression to give %s, got %s', $expected->phrase(), Type::describe($value)),
            $expression,
            $tree->span(),
        );
    }

    public static function argument(string $expression, Node $argument, InvalidArgument $error): self
    {
        return new self($error->getMessage(), $expression, $argument->span(), previous: $error);
    }
}
