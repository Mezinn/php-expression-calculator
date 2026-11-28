<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax\Ast;

enum BinaryOperator
{
    case Add;
    case Subtract;
    case Multiply;
    case Divide;
    case Remainder;
    case Power;
    case Equal;
    case NotEqual;
    case Less;
    case LessOrEqual;
    case Greater;
    case GreaterOrEqual;
    case And;
    case Or;

    public function symbol(): string
    {
        return match ($this) {
            self::Add => '+',
            self::Subtract => '-',
            self::Multiply => '*',
            self::Divide => '/',
            self::Remainder => '%',
            self::Power => '^',
            self::Equal => '==',
            self::NotEqual => '!=',
            self::Less => '<',
            self::LessOrEqual => '<=',
            self::Greater => '>',
            self::GreaterOrEqual => '>=',
            self::And => 'and',
            self::Or => 'or',
        };
    }

    public function precedence(): Precedence
    {
        return match ($this) {
            self::Or => Precedence::Or,
            self::And => Precedence::And,
            self::Equal, self::NotEqual => Precedence::Equality,
            self::Less, self::LessOrEqual, self::Greater, self::GreaterOrEqual => Precedence::Comparison,
            self::Add, self::Subtract => Precedence::Additive,
            self::Multiply, self::Divide, self::Remainder => Precedence::Multiplicative,
            self::Power => Precedence::Power,
        };
    }

    /**
     * 2 ^ 3 ^ 2 is 2 ^ (3 ^ 2), as in mathematics; everything else groups from the left.
     */
    public function isRightAssociative(): bool
    {
        return $this === self::Power;
    }

    /**
     * Comparisons do not chain: a < b < c is an error rather than (a < b) < c.
     */
    public function isChainable(): bool
    {
        return ! in_array($this->precedence(), [Precedence::Equality, Precedence::Comparison], true);
    }
}
