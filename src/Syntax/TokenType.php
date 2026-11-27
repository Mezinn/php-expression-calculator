<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax;

enum TokenType
{
    case Number;
    case Name;
    case True;
    case False;
    case Plus;
    case Minus;
    case Star;
    case Slash;
    case Percent;
    case Caret;
    case Equal;
    case NotEqual;
    case Less;
    case LessOrEqual;
    case Greater;
    case GreaterOrEqual;
    case And;
    case Or;
    case Not;
    case Question;
    case Colon;
    case Comma;
    case LeftParenthesis;
    case RightParenthesis;
    case End;
}
