<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Cache\InMemoryCache;
use Mezinn\ExpressionCalculator\Calculator;
use Mezinn\ExpressionCalculator\Evaluation\CalculationError;
use Mezinn\ExpressionCalculator\Evaluation\TypeMismatch;
use Mezinn\ExpressionCalculator\Evaluation\UnknownFunction;
use Mezinn\ExpressionCalculator\Evaluation\WrongArgumentCount;
use Mezinn\ExpressionCalculator\Expression;
use Mezinn\ExpressionCalculator\Functions\FunctionError;
use Mezinn\ExpressionCalculator\Functions\FunctionRegistry;
use Mezinn\ExpressionCalculator\Functions\InvalidFunction;
use Mezinn\ExpressionCalculator\Money\Money;
use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Number\MathContext;
use Mezinn\ExpressionCalculator\Number\RoundingMode;
use Mezinn\ExpressionCalculator\Syntax\SyntaxError;

describe('the shortcut', function (): void {
    it('evaluates with exact decimals', function (): void {
        $result = Expression::evaluate('(price * qty) * (1 + vat) - discount', [
            'price' => '19.99',
            'qty' => 3,
            'vat' => '0.19',
            'discount' => '5',
        ]);

        expect($result)->toBeInstanceOf(Decimal::class)
            ->and((string) $result)->toBe('66.3643');
    });

    it('compiles', function (): void {
        expect(Expression::compile('a+b')->evaluateNumber(['a' => 1, 'b' => 2])->toString())->toBe('3');
    });
});

describe('compiled expressions', function (): void {
    it('evaluate many times with different variables', function (): void {
        $line = (new Calculator())->compile('round(price * qty * (1 + vat))');

        $totals = array_map(
            static fn(array $item): string => $line->evaluateMoney([...$item, 'vat' => '0.19'])->toString(),
            [
                ['price' => Money::of('19.99', 'EUR'), 'qty' => 3],
                ['price' => Money::of('4.90', 'EUR'), 'qty' => 1],
                ['price' => Money::of('0.99', 'EUR'), 'qty' => 12],
            ],
        );

        expect($totals)->toBe(['71.36 EUR', '5.83 EUR', '14.14 EUR']);
    });

    it('list their variables and print in canonical form', function (): void {
        $compiled = (new Calculator())->compile('(price*qty)*(1+vat)-discount+price');

        expect($compiled->variables())->toBe(['discount', 'price', 'qty', 'vat'])
            ->and($compiled->expression())->toBe('(price*qty)*(1+vat)-discount+price')
            ->and((string) $compiled)->toBe('price * qty * (1 + vat) - discount + price');
    });

    it('give typed results', function (): void {
        $calculator = new Calculator();

        expect($calculator->compile('1 + 1')->evaluateNumber()->toString())->toBe('2')
            ->and($calculator->compile('total * 2')->evaluateMoney(['total' => Money::of(1, 'EUR')])->toString())->toBe('2.00 EUR')
            ->and($calculator->compile('1 < 2')->evaluateBoolean())->toBeTrue();
    });

    it('refuse results of another type', function (string $method, string $expression, string $message): void {
        $compiled = (new Calculator())->compile($expression);

        expect(fn(): mixed => $compiled->{$method}())->toThrow(TypeMismatch::class, $message);
    })->with([
        ['evaluateNumber', '1 < 2', 'Expected the expression to give a number, got boolean true at column 1.'],
        ['evaluateMoney', '1 + 1', 'Expected the expression to give money, got number 2 at column 1.'],
        ['evaluateBoolean', '1 + 1', 'Expected the expression to give a boolean, got number 2 at column 1.'],
    ]);
});

describe('compiling', function (): void {
    it('checks calls in branches that may never run', function (): void {
        $calculator = new Calculator();

        expect(fn(): mixed => $calculator->compile('rare ? rond(x) : x'))
            ->toThrow(UnknownFunction::class, 'Unknown function rond() at column 8. Did you mean "round"?')
            ->and(fn(): mixed => $calculator->compile('rare ? abs(x, 2) : x'))
            ->toThrow(WrongArgumentCount::class, 'abs() takes exactly 1 argument, 2 given at column 8.');
    });

    it('reports syntax errors', function (): void {
        expect(fn(): mixed => (new Calculator())->compile('(price * ) + 1'))->toThrow(SyntaxError::class);
    });
});

describe('custom functions', function (): void {
    it('adds functions without changing the original calculator', function (): void {
        $calculator = new Calculator();
        $withVat = $calculator->withFunction('vat', fn(Money $net): Money => $net->multipliedBy('1.19'));

        expect($withVat->evaluate('round(vat(price) * qty)', ['price' => Money::of('19.99', 'EUR'), 'qty' => 3])->toString())->toBe('71.36 EUR')
            ->and(fn(): mixed => $calculator->compile('vat(price)'))->toThrow(UnknownFunction::class);
    });

    it('passes its precision to functions that ask for it', function (): void {
        $calculator = (new Calculator(new MathContext(2)))
            ->withFunction('share', fn(MathContext $context, Decimal $part, Decimal $whole): Decimal => $context->divide($part, $whole));

        expect($calculator->evaluate('share(1, 3)')->toString())->toBe('0.33');
    });

    it('replaces built-in functions', function (): void {
        $calculator = (new Calculator())->withFunction('round', fn(Decimal $value): Decimal => $value->toScale(0, RoundingMode::HalfEven));

        expect($calculator->evaluate('round(2.5)')->toString())->toBe('2');
    });

    it('reports errors from custom functions at the call', function (): void {
        $calculator = (new Calculator())->withFunction('rate', function (Decimal $percent): Decimal {
            if ($percent->isNegative()) {
                throw new FunctionError('A rate cannot be negative.');
            }

            return $percent->dividedBy(100, 4, RoundingMode::HalfUp);
        });

        expect($calculator->evaluate('rate(19)')->toString())->toBe('0.1900')
            ->and(fn(): mixed => $calculator->evaluate('1 + rate(-5)'))->toThrow(CalculationError::class, 'A rate cannot be negative at column 5.');
    });

    it('refuses closures it cannot call from expressions', function (): void {
        expect(fn(): Calculator => (new Calculator())->withFunction('bad', fn(float $x): float => $x))->toThrow(InvalidFunction::class);
    });

    it('can start without the built-in functions', function (): void {
        $calculator = new Calculator(functions: FunctionRegistry::empty());

        expect($calculator->evaluate('1 + 2')->toString())->toBe('3')
            ->and(fn(): mixed => $calculator->compile('round(1)'))->toThrow(UnknownFunction::class, 'Unknown function round() at column 1.');
    });
});

describe('precision', function (): void {
    it('uses the context it was given', function (): void {
        $calculator = new Calculator(new MathContext(4, RoundingMode::Down));

        expect($calculator->evaluate('2 / 3')->toString())->toBe('0.6666')
            ->and($calculator->evaluate('round(2.5)')->toString())->toBe('2')
            ->and($calculator->context()->scale)->toBe(4);
    });

    it('changes the context without changing the original', function (): void {
        $calculator = new Calculator();
        $strict = $calculator->withContext(new MathContext(rounding: RoundingMode::Unnecessary));

        expect($calculator->evaluate('1 / 3')->toString())->toBe('0.33333333333333333333')
            ->and($strict->evaluate('1 / 8')->toString())->toBe('0.125')
            ->and(fn(): mixed => $strict->evaluate('1 / 3'))->toThrow(CalculationError::class, 'The result needs more than 20 decimal places')
            ->and($strict->functions()->names())->toBe($calculator->functions()->names());
    });
});

describe('caching', function (): void {
    it('parses an expression once', function (): void {
        $cache = new InMemoryCache();
        $calculator = new Calculator(cache: $cache);

        $first = $calculator->compile('price * qty');
        $second = $calculator->compile('price * qty');

        expect($second->tree())->toBe($first->tree())
            ->and($cache->count())->toBe(1);
    });

    it('shares the cache with derived calculators but checks calls against their own functions', function (): void {
        $cache = new InMemoryCache();
        $calculator = new Calculator(cache: $cache);
        $withDouble = $calculator->withFunction('double', fn(Decimal $x): Decimal => $x->multipliedBy(2));

        expect($withDouble->evaluate('double(2)')->toString())->toBe('4')
            ->and(fn(): mixed => $calculator->compile('double(2)'))->toThrow(UnknownFunction::class)
            ->and($cache->count())->toBe(1);
    });

    it('takes another cache', function (): void {
        $cache = new InMemoryCache();

        (new Calculator())->withCache($cache)->compile('1 + 1');

        expect($cache->get('1 + 1'))->not->toBeNull();
    });

    it('does not cache what does not parse', function (): void {
        $cache = new InMemoryCache();

        expect(fn(): mixed => (new Calculator(cache: $cache))->compile('1 +'))->toThrow(SyntaxError::class)
            ->and($cache->count())->toBe(0);
    });
});
