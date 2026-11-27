<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Functions\ExpressionFunction;
use Mezinn\ExpressionCalculator\Functions\InvalidArgument;
use Mezinn\ExpressionCalculator\Functions\InvalidFunction;
use Mezinn\ExpressionCalculator\Money\Money;
use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Number\MathContext;
use Mezinn\ExpressionCalculator\Number\RoundingMode;

describe('signatures', function (): void {
    it('reads the number of arguments from the closure', function (Closure $closure, int $min, ?int $max, string $arity): void {
        $function = ExpressionFunction::fromClosure('f', $closure);

        expect($function->minArguments())->toBe($min)
            ->and($function->maxArguments())->toBe($max)
            ->and($function->describeArity())->toBe($arity);
    })->with([
        'none' => [fn(): bool => true, 0, 0, 'no arguments'],
        'one' => [fn(Decimal $x): Decimal => $x, 1, 1, 'exactly 1 argument'],
        'two' => [fn(Decimal $x, Decimal $y): Decimal => $x, 2, 2, 'exactly 2 arguments'],
        'optional' => [fn(Decimal $x, int $places = 0): Decimal => $x, 1, 2, '1 to 2 arguments'],
        'nullable optional' => [fn(Decimal $x, ?int $places = null): Decimal => $x, 1, 2, '1 to 2 arguments'],
        'variadic' => [fn(Decimal $x, Decimal ...$rest): Decimal => $x, 1, null, 'at least 1 argument'],
        'only variadic' => [fn(Decimal ...$values): Decimal => Decimal::zero(), 0, null, 'at least 0 arguments'],
        'context' => [fn(MathContext $context, Decimal $x): Decimal => $x, 1, 1, 'exactly 1 argument'],
    ]);

    it('knows which argument counts it accepts', function (): void {
        $function = ExpressionFunction::fromClosure('round', fn(Decimal $x, int $places = 0): Decimal => $x);

        expect($function->acceptsArgumentCount(0))->toBeFalse()
            ->and($function->acceptsArgumentCount(1))->toBeTrue()
            ->and($function->acceptsArgumentCount(2))->toBeTrue()
            ->and($function->acceptsArgumentCount(3))->toBeFalse();
    });

    it('refuses names expressions cannot call', function (string $name): void {
        expect(fn(): ExpressionFunction => ExpressionFunction::fromClosure($name, fn(): bool => true))
            ->toThrow(InvalidFunction::class, "\"{$name}\" cannot be a function name");
    })->with(['', '1st', 'vat-rate', 'and', 'not', 'true', "f\n"]);

    it('refuses parameters it cannot pass', function (Closure $closure, string $message): void {
        expect(fn(): ExpressionFunction => ExpressionFunction::fromClosure('f', $closure))->toThrow(InvalidFunction::class, $message);
    })->with([
        'untyped' => [fn($x): bool => true, 'Parameter $x of f() is untyped'],
        'string' => [fn(string $x): bool => true, 'Parameter $x of f() is typed string'],
        'float' => [fn(float $x): bool => true, 'Parameter $x of f() is typed float'],
        'int in a union' => [fn(int|Decimal $x): bool => true, 'Parameter $x of f() is typed'],
        'required nullable' => [fn(?Decimal $x): bool => true, 'Parameter $x of f() may be null only as an optional parameter'],
        'nullable with a value' => [fn(?int $x = 2): bool => true, 'Parameter $x of f() may be null only'],
        'by reference' => [fn(Decimal &$x): bool => true, 'Parameter $x of f() cannot be passed by reference.'],
        'intersection' => [fn(Countable&Traversable $x): bool => true, 'Parameter $x of f() is typed'],
    ]);

    it('refuses return types expressions cannot hold', function (Closure $closure, string $message): void {
        expect(fn(): ExpressionFunction => ExpressionFunction::fromClosure('f', $closure))->toThrow(InvalidFunction::class, $message);
    })->with([
        'undeclared' => [fn() => true, 'f() returns an undeclared type'],
        'int' => [fn(): int => 1, 'f() returns int'],
        'nullable' => [fn(): ?Decimal => null, 'f() returns ?'],
        'mixed' => [fn(): mixed => 1, 'f() returns mixed'],
    ]);
});

describe('calls', function (): void {
    it('passes the arguments and returns the result', function (): void {
        $vat = ExpressionFunction::fromClosure('vat', fn(Money $net, Decimal $rate): Money => $net->multipliedBy($rate->plus(1)));

        $result = $vat->call([Money::of('100', 'EUR'), Decimal::of('0.19')], new MathContext());

        expect($result)->toBeInstanceOf(Money::class)
            ->and((string) $result)->toBe('119.0000 EUR');
    });

    it('passes whole numbers as int', function (): void {
        $function = ExpressionFunction::fromClosure('round', fn(Decimal $x, int $places = 0): Decimal => $x->toScale($places, RoundingMode::HalfUp));

        expect((string) $function->call([Decimal::of('2.345'), Decimal::of('2.00')], new MathContext()))->toBe('2.35')
            ->and((string) $function->call([Decimal::of('2.5')], new MathContext()))->toBe('3');
    });

    it('passes the context to functions that ask for it', function (): void {
        $function = ExpressionFunction::fromClosure('half', fn(MathContext $context, Decimal $x): Decimal => $context->divide($x, Decimal::of(2)));

        expect((string) $function->call([Decimal::of('1')], new MathContext(scale: 0, rounding: RoundingMode::Down)))->toBe('0');
    });

    it('passes variadic arguments', function (): void {
        $sum = ExpressionFunction::fromClosure('sum', fn(Decimal ...$values): Decimal => array_reduce($values, static fn(Decimal $a, Decimal $b): Decimal => $a->plus($b), Decimal::zero()));

        expect((string) $sum->call([Decimal::of(1), Decimal::of(2), Decimal::of(3)], new MathContext()))->toBe('6')
            ->and((string) $sum->call([], new MathContext()))->toBe('0');
    });

    it('refuses arguments of the wrong type and says which', function (array $arguments, int $argument, string $message): void {
        $function = ExpressionFunction::fromClosure('f', fn(Decimal|Money $x, int $places = 0, bool ...$flags): bool => true);

        try {
            $function->call($arguments, new MathContext());
            $this->fail('No InvalidArgument');
        } catch (InvalidArgument $error) {
            expect($error->argument)->toBe($argument)
                ->and($error->getMessage())->toBe($message);
        }
    })->with([
        [[true], 0, 'f() expects argument 1 to be a number or money, got boolean true'],
        [[Decimal::one(), Decimal::of('2.5')], 1, 'f() expects argument 2 to be a whole number, got number 2.5'],
        [[Decimal::one(), Decimal::of('99999999999999999999')], 1, 'f() expects argument 2 to be a whole number, got number 99999999999999999999'],
        [[Decimal::one(), Money::of(2, 'EUR')], 1, 'f() expects argument 2 to be a whole number, got money 2.00 EUR'],
        [[Decimal::one(), Decimal::one(), true, Decimal::one()], 3, 'f() expects argument 4 to be a boolean, got number 1'],
    ]);

    it('refuses to be called with the wrong number of arguments', function (): void {
        $function = ExpressionFunction::fromClosure('abs', fn(Decimal $x): Decimal => $x->abs());

        expect(fn(): Decimal|Money|bool => $function->call([], new MathContext()))
            ->toThrow(LogicException::class, 'abs() takes exactly 1 argument, 0 given.');
    });
});
