# Exact expression calculator for PHP

[![CI](https://github.com/mezinn/php-expression-calculator/actions/workflows/ci.yml/badge.svg)](https://github.com/mezinn/php-expression-calculator/actions/workflows/ci.yml)

Pricing rules, invoice lines, fees and discounts often live in configuration or in a database
as formulas that business people can read. This library evaluates such formulas with exact
decimal and money arithmetic: no floats anywhere, no `eval()`, and errors that point at the
character that is wrong.

```php
use Mezinn\ExpressionCalculator\Expression;

Expression::evaluate('(price * qty) * (1 + vat) - discount', [
    'price' => '19.99',
    'qty' => 3,
    'vat' => '0.19',
    'discount' => '5',
]);
// Decimal 66.3643, exactly: with floats, 0.1 + 0.2 is already 0.30000000000000004
```

It is a framework-free Composer package for PHP 8.3+, built on [mezinn/number](../number) and
[mezinn/money](../money) from the same repository.

## What's in here

- **Exact numbers.** An immutable `Decimal` with explicit scale and ten rounding modes.
  Addition, subtraction and multiplication never round; division, negative powers and square
  roots round to a precision you choose.
- **Money that does not lose cents.** `Money` keeps every digit until you round, refuses to mix
  currencies, knows ISO 4217 minor units and splits an amount by ratios so the parts always add
  up.
- **A small, strict language.** Arithmetic, comparisons, `and`/`or`/`not`, `?:`, variables and
  functions, with the precedence people expect (`-2 ^ 2` is `-4`). Numbers, money and booleans
  never convert into each other behind your back.
- **Your own functions** from typed closures: the signature is the function's signature.
- **Errors with a caret.** Syntax errors, unknown names (with "did you mean"), type mismatches,
  division by zero: every one says where, and why.
- **Compile once, evaluate many times**, with parsed expressions cached in memory or in any
  PSR-16 cache.
- **Strict by construction.** `final` and `readonly` classes, PHPStan at max level with strict
  rules, Deptrac layers, Pest architecture tests, thousands of tests including seeded property
  tests and a BCMath oracle, CI on PHP 8.3–8.5 with GMP, with BCMath, and with neither.

## Install

```bash
composer require mezinn/expression-calculator
```

PHP 8.3 or newer. GMP or BCMath make large numbers faster but are not required: mezinn/number
uses whichever is loaded and falls back to its own engine in plain PHP.

## Tour

### Variables

Numbers come in as numeric strings, ints or `Decimal`s; money as `Money`; flags as `bool`.
Floats are refused with an explanation, because `0.1` as a float is
`0.1000000000000000055511151231257827`, and an exact calculator would faithfully keep that.

```php
Expression::evaluate('total > 100 and not vip ? total * 0.95 : total', [
    'total' => '149.90',
    'vip' => false,
]);
// Decimal 142.4050
```

### Money

Money arithmetic is exact: nothing is rounded until you ask, so a long calculation rounds once
instead of drifting by a cent at every step.

```php
use Mezinn\Money\Money;

$line = [
    'price' => Money::of('19.99', 'EUR'),
    'qty' => 3,
    'vat' => '0.19',
    'discount' => Money::of('5', 'EUR'),
];

Expression::evaluate('(price * qty) * (1 + vat) - discount', $line); // Money 66.3643 EUR
Expression::evaluate('round((price * qty) * (1 + vat) - discount)', $line); // Money 66.36 EUR

Money::of('100', 'EUR')->allocate(1, 1, 1); // 33.34, 33.33 and 33.33 EUR
Money::of('100', 'EUR')->allocate(70, 20, 10); // 70.00, 20.00 and 10.00 EUR
```

Money adds to, subtracts from and compares with money in the same currency, and is multiplied
or divided by numbers. Money divided by money is a plain ratio. `price + 1` is an error: it is
never clear whether the 1 means a euro, a cent or a percent.

### A calculator of your own

`Calculator` holds the functions and the precision. It is immutable; `with*()` methods return
a new one.

```php
use Mezinn\ExpressionCalculator\Calculator;
use Mezinn\Money\Money;
use Mezinn\Number\Decimal;
use Mezinn\Number\MathContext;
use Mezinn\Number\RoundingMode;

$calculator = (new Calculator(new MathContext(scale: 10, rounding: RoundingMode::HalfEven)))
    ->withFunction('gross', fn(Money $net, Decimal $vat): Money => $net->multipliedBy($vat->plus(Decimal::one())))
    ->withFunction('percent', fn(Decimal $value): Decimal => $value->dividedBy(Decimal::of(100), 4, RoundingMode::HalfUp));

$calculator->evaluate('round(gross(price, percent(19)) * qty)', [
    'price' => Money::of('19.99', 'EUR'),
    'qty' => 3,
]);
// Money 71.36 EUR
```

A function's parameters may be `Decimal`, `Money`, `bool` or a union of them, or `int` for
whole numbers; optional and variadic parameters work as in PHP. A first parameter typed
`MathContext` receives the calculator's precision and is not an argument in expressions.
Signatures that cannot work, such as a `float` parameter, fail when the function is added, not
when it is first called. To reject input, throw `FunctionError`; it is reported at the call.

### Compile once, evaluate many times

```php
$total = $calculator->compile('round(price * qty * (1 + vat))');

foreach ($lines as $line) {
    $total->evaluateMoney(['price' => $line->price, 'qty' => $line->qty, 'vat' => '0.19']);
}

$total->variables(); // ['price', 'qty', 'vat']
(string) $total;     // the canonical form: "round(price * qty * (1 + vat))"
```

Compiling parses the expression and checks every function call in it, including those in
branches that may never run, so a misspelt function fails on the first request, not on the one
order that takes the rare branch. `evaluateNumber()`, `evaluateMoney()` and `evaluateBoolean()`
return precise types for static analysis and throw if the expression gives something else.

### Errors

Every error from an expression implements `SourceError`. The message says where and shows it:

```
Unknown variable "qyt" at column 9. Did you mean "qty"?

    price * qyt
            ^^^
```

```
Cannot use "+" with money and a number at column 1. Money adds to and compares with money only; numbers can multiply or divide it.

    price + 1
    ^^^^^^^^^
```

```
Expected ")" to close the "(" at column 1 but found the end of the expression at column 13.

    (a + (b * c)
                ^
```

`reason()`, `line()`, `column()` and `span()` give the parts separately, for an editor that
wants to underline the problem itself.

| Exception | When |
| --- | --- |
| `SyntaxError` | the expression is not well formed |
| `UnknownVariable`, `UnknownFunction` | a name is not known, with a suggestion when one is close |
| `WrongArgumentCount` | `abs(1, 2)`; reported when compiling |
| `TypeMismatch` | `1 + true`, `price * price`, a condition that is not a boolean, a wrong argument type |
| `CalculationError` | division by zero, mixed currencies, a power too large, a `FunctionError`; the original exception is `getPrevious()` |
| `InvalidVariable` | a variable's value cannot be used, such as a float |

All of them, and every other exception the package throws, implement `CalculatorException`.

## The language

| Precedence | Operators | Groups | Operands |
| --- | --- | --- | --- |
| 1 (loosest) | `c ? a : b` | from the right | the condition is a boolean; only the chosen branch is evaluated |
| 2 | `or`, `\|\|` | from the left | booleans; the right side is evaluated only if needed |
| 3 | `and`, `&&` | from the left | booleans; the right side is evaluated only if needed |
| 4 | `not`, `!` | prefix | a boolean |
| 5 | `==`, `!=` | not chainable | two values of the same type |
| 6 | `<`, `<=`, `>`, `>=` | not chainable | two numbers, or money in one currency |
| 7 | `+`, `-` | from the left | two numbers, or money in one currency |
| 8 | `*`, `/`, `%` | from the left | numbers; money times or divided by a number; money divided by money |
| 9 | `-x`, `+x` | prefix | a number or money |
| 10 (tightest) | `^` | from the right | a number to a whole power |

- `not` binds looser than comparisons, so `not total > 100` negates the comparison; where that
  would be ambiguous, as in `a == not b`, it has to be parenthesised.
- `a < b < c` is a syntax error with a hint, not a comparison of a boolean with `c`.
- Comparing values of different types is an error rather than `false`, because it is always a
  mistake.
- Numbers are written plainly: `19.99`, `0.5`, `1000`. Names are letters, digits and `_`.
  `true` and `false` are booleans. Whitespace, including line breaks, is free.

| Function | |
| --- | --- |
| `abs(x)` | absolute value of a number or money |
| `min(x, ...)`, `max(x, ...)` | of numbers, or of money in one currency |
| `round(x, places?)` | with the calculator's rounding mode |
| `floor(x, places?)`, `ceil(x, places?)` | towards negative or positive infinity |
| `sqrt(x)` | to the calculator's scale |

`round`, `floor` and `ceil` keep no decimal places for numbers by default and the currency's
minor unit for money: `round(23.7881 EUR)` is `23.79 EUR`, `round(2.345, 2)` is `2.35`.

## Numbers

```php
use Mezinn\Number\Decimal;
use Mezinn\Number\RoundingMode;

Decimal::of('0.1')->plus(Decimal::of('0.2'));            // 0.3
Decimal::of('1.10')->multipliedBy(Decimal::of('2.5'));   // 2.750: the scales add up
Decimal::of('1')->dividedBy(Decimal::of('3'), 4, RoundingMode::HalfUp); // 0.3333
Decimal::of('1.55')->toScale(1);                         // throws: digits would be lost
Decimal::of('2.5')->toScale(0, RoundingMode::HalfEven);  // 2
```

Numbers come from [mezinn/number](../number), which explains them in full: decimals combine only
with decimals, and nothing rounds unless told how.

`MathContext` sets the precision of what cannot always be exact inside expressions: division,
negative powers, and square roots are computed to `scale` decimal places (20 by default) with
`rounding` (half up by default), then trailing zeros are dropped, so `1 / 4` is `0.25` and
`1 / 3` is `0.33333333333333333333`. With `RoundingMode::Unnecessary`, any inexact result is an
error instead: `1 / 8` works, `1 / 3` does not.

## Safe for untrusted expressions

Expressions are parsed and walked, never turned into PHP code. On top of that:

- **Nesting is capped** at 100 levels, so a thousand opening parentheses cannot exhaust the stack.
- **Numbers are capped** at 1,000 digits, in expressions and in variables.
- **Powers are capped** at results of about 10,000 digits, estimated before computing, so
  `9 ^ 9 ^ 9` fails at once instead of running for hours.
- **The PSR-16 cache stores JSON**, not serialized objects, and validates every field when
  reading it back, so a shared cache cannot make the calculator instantiate arbitrary classes.
- **Messages quote input safely**: control characters are escaped and long values shortened.

## Design decisions

**Numbers and money as packages of their own.** The calculator only parses and evaluates;
exact arithmetic lives in mezinn/number and currencies in mezinn/money, each usable without the
other. The calculator reaches numbers through `Decimal` and `MathContext` alone, never through
the engine underneath, which Deptrac enforces. The suite runs with GMP, with BCMath, and with
neither in CI, and a property test checks evaluated expressions against BCMath.

**A Pratt parser.** Every operator has a binding power, and parsing the right operand stops at
the first operator that binds more loosely. The grammar stays a table instead of ten nearly
identical methods, and adding an operator is one line. Spans come from the tokens, so errors
can underline exactly the part that failed, parentheses included.

**A visitor over an immutable tree.** The parser, the printer, the evaluator, the call checker
and the cache codec each implement `NodeVisitor`, so a new kind of node fails static analysis
in every place that does not handle it yet. The printer and the parser are tested against each
other: 500 random trees are printed and parsed back to the same tree.

**No implicit conversions.** Numbers, money and booleans never turn into one another, and
comparing different types is an error. A formula that adds a flag to a price is a bug, and the
earlier it fails, the cheaper it is.

**Money rounds once.** Rounding after every operation is how invoices end up a cent off from
the sum of their lines. Money keeps every digit until `round()` is called; `Money::allocate()`
then splits rounded amounts without losing or inventing a cent.

**Compile-time checks.** Function names and argument counts are checked when an expression is
compiled, for every call in every branch. Variables are checked when they are used, because a
branch that is not taken may legitimately refer to a value that is not there.

## Quality

| Rule | Enforced by |
| --- | --- |
| `declare(strict_types=1)`, `final` classes, no protected methods, strict comparisons | Pint ([`pint.json`](../../pint.json)), Pest `strict` preset |
| Values, trees, functions and the calculator are `readonly` | Pest architecture test |
| No `eval`, `unserialize`, `mt_rand`, debug output | Pest `security` and `php` presets |
| Layers use only the layers below them: syntax, functions, evaluation, cache, API; numbers only through their types | Deptrac ([`deptrac.yaml`](../../deptrac.yaml)) |
| Types, including implicit `mixed`, benevolent unions and unchecked array offsets | PHPStan at max level with strict and deprecation rules |
| Algebraic laws, rounding bounds, allocation invariants, parse/print round trips, BCMath oracle | Seeded property tests in [`tests/Property`](tests/Property) |
| At least 98 % line coverage | CI |

```bash
composer check   # Pint, PHPStan, Deptrac and Pest, as CI runs them
composer bench   # PHPBench
```

Every commit in the history passes `composer check` on its own.

## Benchmarks

PHPBench, PHP 8.3 with OPcache and GMP, in Docker on an Apple M3 laptop; mode of 5 iterations
of 1,000 revolutions each. The machine was not idle, so compare the rows with each other rather
than with other machines. The first column is this version; the second is the previous one,
on brick/math, measured right after it under the same load.

| Benchmark | mezinn/number | brick/math |
| --- | --- | --- |
| Invoice formula written by hand with `Decimal` | 4.1 µs | 7.6 µs |
| Evaluate the compiled invoice formula (numbers) | 9.3 µs | 12.7 µs |
| Evaluate the compiled invoice formula (money) | 11.0 µs | 14.6 µs |
| Evaluate a compiled discount rule with `?:`, `min`, and `max` | 12.7 µs | 16.2 µs |
| Parse the invoice formula | 23 µs | 24 µs |
| Parse the discount rule | 58 µs | 62 µs |
| `Expression::evaluate()` of the invoice formula, parsed tree in memory | 10.8 µs | 14.1 µs |
| The same with a new `Calculator` and a cold cache | 33 µs | 37 µs |
| The same with the tree from a PSR-16 cache | 19 µs | 23 µs |

What they say:

- Evaluating costs a little over twice as much as writing the formula by hand with `Decimal`:
  the rest goes into walking the tree and checking types.
- Parsing costs more than evaluating, so compiling once pays off from the second evaluation,
  and the in-memory cache of a `Calculator` does that for you.
- Reading a tree back from a PSR-16 cache is cheaper than parsing it, but not free: JSON
  decoding and validation take about a third of the time of a parse. It is worth it for long
  formulas and for fast caches, such as APCu.
- Reuse calculators: the first one in a process reads the signatures of the built-in functions
  by reflection.

## License

MIT, see [LICENSE](LICENSE).
