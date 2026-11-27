<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Calculator;
use Mezinn\ExpressionCalculator\CompiledExpression;
use Mezinn\ExpressionCalculator\Evaluation\Variables;
use Mezinn\ExpressionCalculator\Functions\ExpressionFunction;
use Mezinn\ExpressionCalculator\Functions\FunctionRegistry;
use Mezinn\ExpressionCalculator\Functions\Parameter;
use Mezinn\ExpressionCalculator\Money\Currency;
use Mezinn\ExpressionCalculator\Money\Money;
use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Number\MathContext;
use Mezinn\ExpressionCalculator\Syntax\Span;
use Mezinn\ExpressionCalculator\Syntax\Token;

arch('php')->preset()->php();

arch('security')->preset()->security();

arch('strict')->preset()->strict();

arch('values, trees and the calculator are immutable')
    ->expect([
        'Mezinn\ExpressionCalculator\Syntax\Ast',
        Decimal::class,
        MathContext::class,
        Currency::class,
        Money::class,
        Span::class,
        Token::class,
        ExpressionFunction::class,
        Parameter::class,
        FunctionRegistry::class,
        Variables::class,
        Calculator::class,
        CompiledExpression::class,
    ])
    ->classes()
    ->toBeReadonly();

arch('brick/math stays behind Decimal')
    ->expect('Brick\Math')
    ->toOnlyBeUsedIn('Mezinn\ExpressionCalculator\Number\Decimal');

arch('exceptions are named for what went wrong, not for being exceptions')
    ->expect('Mezinn\ExpressionCalculator')
    ->not->toHaveSuffix('Exception')
    ->ignoring('Mezinn\ExpressionCalculator\Exception\CalculatorException');

arch('source code does not depend on the tests')
    ->expect('Mezinn\ExpressionCalculator')
    ->not->toUse('Mezinn\ExpressionCalculator\Tests')
    ->ignoring(['Mezinn\ExpressionCalculator\Tests', 'Mezinn\ExpressionCalculator\Benchmarks']);
