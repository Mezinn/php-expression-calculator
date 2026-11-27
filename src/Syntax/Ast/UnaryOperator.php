<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax\Ast;

enum UnaryOperator
{
    case Negate;
    case Identity;
    case Not;

    public function symbol(): string
    {
        return match ($this) {
            self::Negate => '-',
            self::Identity => '+',
            self::Not => 'not',
        };
    }
}
