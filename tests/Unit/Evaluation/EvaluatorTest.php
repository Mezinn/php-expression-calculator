<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Evaluation\CalculationError;
use Mezinn\ExpressionCalculator\Evaluation\Evaluator;
use Mezinn\ExpressionCalculator\Evaluation\TypeMismatch;
use Mezinn\ExpressionCalculator\Evaluation\UnknownFunction;
use Mezinn\ExpressionCalculator\Evaluation\UnknownVariable;
use Mezinn\ExpressionCalculator\Evaluation\Variables;
use Mezinn\ExpressionCalculator\Evaluation\WrongArgumentCount;
use Mezinn\ExpressionCalculator\Functions\Builtins;
use Mezinn\ExpressionCalculator\Money\Money;
use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Number\DivisionByZero;
use Mezinn\ExpressionCalculator\Number\InvalidOperation;
use Mezinn\ExpressionCalculator\Number\MathContext;
use Mezinn\ExpressionCalculator\Syntax\Parser;
use Mezinn\ExpressionCalculator\Syntax\SourceError;

/**
 * Evaluates with the built-in functions and prints the result: "2.5", "true", "19.99 EUR".
 *
 * @param array<string, mixed> $variables
 */
function calculate(string $expression, array $variables = [], MathContext $context = new MathContext()): string
{
    $result = (new Evaluator($expression, Builtins::registry(), $context, Variables::from($variables)))->evaluate(Parser::parse($expression));

    return is_bool($result) ? ($result ? 'true' : 'false') : $result->toString();
}

/**
 * @param class-string<SourceError> $type
 * @param array<string, mixed> $variables
 */
function expectEvaluationError(string $expression, array $variables, string $type, string $message): SourceError
{
    try {
        calculate($expression, $variables);
    } catch (SourceError $error) {
        expect($error)->toBeInstanceOf($type)
            ->and($error->getMessage())->toStartWith($message);

        return $error;
    }

    throw new PHPUnit\Framework\AssertionFailedError("Evaluated without an error: {$expression}");
}

describe('numbers', function (): void {
    it('calculates exactly', function (string $expression, string $expected): void {
        expect(calculate($expression))->toBe($expected);
    })->with([
        ['0.1 + 0.2', '0.3'],
        ['0.1 + 0.2 == 0.3', 'true'],
        ['1.10 * 3', '3.30'],
        ['10 - 0.01', '9.99'],
        ['1 / 3', '0.33333333333333333333'],
        ['10 / 4', '2.5'],
        ['7 % 3', '1'],
        ['-7.5 % 2', '-1.5'],
        ['2 ^ 10', '1024'],
        ['2 ^ -2', '0.25'],
        ['1.5 ^ 2', '2.25'],
        ['-2 ^ 2', '-4'],
        ['(-2) ^ 2', '4'],
        ['2 ^ 3 ^ 2', '512'],
        ['-(3 - 5)', '2'],
        ['+3', '3'],
        ['123456789012345678901234567890 * 10', '1234567890123456789012345678900'],
    ]);

    it('uses the variables passed in', function (): void {
        $variables = ['price' => '19.99', 'qty' => 3, 'vat' => Decimal::of('0.19'), 'discount' => '5'];

        expect(calculate('(price * qty) * (1 + vat) - discount', $variables))->toBe('66.3643');
    });

    it('divides with the precision of the context', function (): void {
        expect(calculate('2 / 3', context: new MathContext(4)))->toBe('0.6667')
            ->and(calculate('2 ^ -3', context: new MathContext(2)))->toBe('0.13');
    });

    it('calls functions', function (): void {
        expect(calculate('round(price * 1.19, 2)', ['price' => '19.99']))->toBe('23.79')
            ->and(calculate('max(1, min(5, x), 3)', ['x' => '4.5']))->toBe('4.5')
            ->and(calculate('sqrt(2) ^ 2', context: new MathContext(10)))->toBe('2.00000000007609869376');
    });
});

describe('comparisons and logic', function (): void {
    it('compares and combines', function (string $expression, string $expected): void {
        expect(calculate($expression, ['total' => '120.50', 'vip' => true]))->toBe($expected);
    })->with([
        ['total > 100', 'true'],
        ['total >= 120.5', 'true'],
        ['total < 120.50', 'false'],
        ['total <= 120.49', 'false'],
        ['total == 120.500', 'true'],
        ['total != 120.5', 'false'],
        ['vip == true', 'true'],
        ['true != false', 'true'],
        ['total > 100 and vip', 'true'],
        ['total > 200 or not vip', 'false'],
        ['not total > 200', 'true'],
        ['total > 100 ? total * 0.9 : total', '108.450'],
        ['total > 200 ? total * 0.9 : total', '120.50'],
        ['vip ? 1 : total > 100 ? 2 : 3', '1'],
    ]);

    it('evaluates only what it needs', function (string $expression, string $expected): void {
        expect(calculate($expression, ['qty' => 0, 'flag' => false]))->toBe($expected);
    })->with([
        ['flag and missing', 'false'],
        ['not flag or missing', 'true'],
        ['qty == 0 or 1 / qty > 1', 'true'],
        ['qty > 0 and 10 / qty > 1', 'false'],
        ['qty == 0 ? 0 : 10 / qty', '0'],
        ['qty == 0 ? 0 : missing', '0'],
    ]);
});

describe('errors', function (): void {
    it('points at unknown variables and suggests the closest name', function (): void {
        $error = expectEvaluationError('price * qyt', ['price' => 1, 'qty' => 2], UnknownVariable::class, 'Unknown variable "qyt" at column 9. Did you mean "qty"?');

        expect($error->column())->toBe(9)
            ->and($error->span()->length())->toBe(3);
    });

    it('points at unknown functions and suggests the closest name', function (): void {
        expectEvaluationError('1 + rond(x)', ['x' => 1], UnknownFunction::class, 'Unknown function rond() at column 5. Did you mean "round"?');
    });

    it('checks the number of arguments', function (string $expression, string $message): void {
        expectEvaluationError($expression, [], WrongArgumentCount::class, $message);
    })->with([
        ['abs(1, 2)', 'abs() takes exactly 1 argument, 2 given at column 1.'],
        ['round()', 'round() takes 1 to 2 arguments, 0 given at column 1.'],
        ['1 + max()', 'max() takes at least 1 argument, 0 given at column 5.'],
    ]);

    it('reports calculation errors where they happen', function (): void {
        $error = expectEvaluationError('price / (qty - qty) + 1', ['price' => 1, 'qty' => 2], CalculationError::class, "Division by zero at column 1.\n\n    price / (qty - qty) + 1\n    ^^^^^^^^^^^^^^^^^^^");

        expect($error->getPrevious())->toBeInstanceOf(DivisionByZero::class);
    });

    it('refuses exponents that are not whole numbers', function (): void {
        expectEvaluationError('2 ^ 0.5', [], CalculationError::class, 'The exponent must be a whole number, got 0.5 at column 5.');
    });

    it('refuses powers that grow too large', function (): void {
        $error = expectEvaluationError('9 ^ 99999', [], CalculationError::class, 'The power would have more than 10000 digits at column 1.');

        expect($error->getPrevious())->toBeInstanceOf(InvalidOperation::class);
    });

    it('refuses to mix types', function (string $expression, string $message): void {
        expectEvaluationError($expression, ['flag' => true, 'price' => Money::of(1, 'EUR')], TypeMismatch::class, $message);
    })->with([
        ['1 + flag', 'Cannot use "+" with a number and a boolean at column 1.'],
        ['flag * 2', 'Cannot use "*" with a boolean and a number at column 1.'],
        ['1 < flag', 'Cannot use "<" with a number and a boolean at column 1.'],
        ['1 == flag', 'Cannot use "==" with a number and a boolean at column 1.'],
        ['-flag', 'Cannot use "-" with a boolean at column 1.'],
        ['not 5', 'Cannot use "not" with a number at column 1.'],
        ['5 and flag', 'Each side of "and" must be a boolean, got number 5 at column 1.'],
        ['flag and 5', 'Each side of "and" must be a boolean, got number 5 at column 10.'],
        ['false or 5', 'Each side of "or" must be a boolean, got number 5 at column 10.'],
        ['1 ? 2 : 3', 'The condition must be a boolean, got number 1 at column 1.'],
        ['round(flag)', 'round() expects argument 1 to be a number or money, got boolean true at column 7.'],
        ['round(2.5, 0.5)', 'round() expects argument 2 to be a whole number, got number 0.5 at column 12.'],
    ]);

    it('reports errors from functions at the call', function (): void {
        $error = expectEvaluationError('1 + max(1, price)', ['price' => Money::of(1, 'EUR')], CalculationError::class, 'max() cannot compare a number with money at column 5.');

        expect($error->span()->length())->toBe(13);
    });
});
