# mezinn/number

Integers and decimals of any size for PHP 8.3+: immutable, strictly typed, and exact. It does
one thing: arithmetic. Its own engine runs on plain PHP, and on GMP or BCMath when either is
loaded.

```php
use Mezinn\Number\Decimal;
use Mezinn\Number\RoundingMode;

Decimal::of('0.1')->plus(Decimal::of('0.2'));                       // 0.3, not 0.30000000000000004
Decimal::of('1.10')->multipliedBy(Decimal::of('2.5'));              // 2.750: exact, the scales add up
Decimal::of('1')->dividedBy(Decimal::of('3'), 4, RoundingMode::HalfUp); // 0.3333: division says how
```

## Install

```bash
composer require mezinn/number
```

No dependencies. GMP or BCMath make it faster, but neither is required.

## Strict by design

- **Two types, never mixed.** `Integer` combines only with `Integer`, `Decimal` only with
  `Decimal`. There are no `int` or `string` operands to convert silently; values are created
  with `of()` and converted explicitly with `Integer::toDecimal()` and
  `Decimal::toInteger(RoundingMode)`.
- **No floats.** Neither type can be created from a float: a float has already lost the digits
  this package exists to keep.
- **No silent rounding.** Addition, subtraction, and multiplication are exact. Division, square
  roots, and narrowing a scale take a rounding mode, and the default, `Unnecessary`, refuses to
  drop a non-zero digit.
- **Plain input only.** `of()` accepts `42`, `-7`, `+3`, `007`, and `19.99`; it refuses `.5`,
  `1.`, `1e3`, `1_000`, whitespace, and anything over 1,000 digits.
- **Immutable values.** Every operation returns a new number.

## Integers

```php
use Mezinn\Number\Integer;
use Mezinn\Number\RoundingMode;

$a = Integer::of('123456789012345678901234567890');

$a->multipliedBy($a);                                    // 15241578753238836750495351562536198787501905199875019052100
Integer::of('7')->dividedBy(Integer::of('2'), RoundingMode::HalfEven); // 4
Integer::of('-7')->remainder(Integer::of('2'));           // -1: the sign of the dividend
Integer::of('2')->power(100);                            // 1267650600228229401496703205376
Integer::of('99')->squareRoot();                         // 9: the integer part
```

## Decimals

A `Decimal` is an integer and a scale, the number of digits after the point. The scale is
kept: `1.50` stays `1.50` until it is changed on purpose.

```php
use Mezinn\Number\Decimal;
use Mezinn\Number\RoundingMode;

$price = Decimal::of('19.99');

$price->toScale(4);                                      // 19.9900
$price->toScale(1, RoundingMode::HalfEven);              // 20.0
$price->toScale(1);                                      // throws RoundingNecessary
Decimal::of('2')->squareRoot(10, RoundingMode::HalfUp);  // 1.4142135624
Decimal::of('1.2500')->withoutTrailingZeros();           // 1.25
Decimal::of('-2.5')->toInteger(RoundingMode::HalfEven);  // Integer -2
```

`MathContext` holds a scale and a rounding mode for code that divides often. Its results drop
trailing zeros, so `1 / 4` is `0.25` rather than `0.25000000000000000000`:

```php
use Mezinn\Number\MathContext;

$context = new MathContext(scale: 20, rounding: RoundingMode::HalfUp);

$context->divide(Decimal::of('1'), Decimal::of('3'));   // 0.33333333333333333333
$context->power(Decimal::of('2'), -3);                  // 0.125
$context->squareRoot(Decimal::of('2'));                 // 1.4142135623730950488
```

## Rounding

Ten modes: `Unnecessary`, `Up`, `Down`, `Ceiling`, `Floor`, `HalfUp`, `HalfDown`, `HalfCeiling`,
`HalfFloor`, and `HalfEven`. The eight that `java.math.RoundingMode` also has behave as there:
the tests check them against its table, extended with the two modes that break ties towards an
infinity.

Every operation that rounds asks one function, `RoundingMode::roundsAwayFromZero()`, with what
it is about to drop: the sign, how the dropped part compares with one half, and whether the
truncated value is odd. A number type built on this package can round the same way by calling
it too.

## Calculators

Both types delegate integer arithmetic to a `Calculator`, a contract of seven methods on
canonical integer strings. Three implementations come with the package:

| Calculator | Needs | Algorithms |
| --- | --- | --- |
| `GmpCalculator` | ext-gmp | GMP's |
| `BcMathCalculator` | ext-bcmath | BCMath's, at scale zero |
| `NativeCalculator` | 64-bit PHP | nine-digit limbs, schoolbook multiplication, Knuth's algorithm D for division, Newton's method for square roots |

`Calculators::current()` picks the fastest available, in that order. To use another one,
including your own, plug it in once:

```php
use Mezinn\Number\Engine\Calculators;
use Mezinn\Number\Engine\NativeCalculator;

Calculators::use(new NativeCalculator());
```

## Limits

- **Input**: at most 1,000 digits per number, so untrusted input cannot make a process work on
  numbers with millions of digits.
- **Powers**: at most about 10,000 digits, estimated as the digits of the base times the
  exponent before anything is computed, so `9 ^ 999999` fails at once.

Both limits are public constants, `MAX_INPUT_DIGITS` and `MAX_POWER_DIGITS`, on each type.

Every exception the package throws implements `NumberException`.

## Tests

- **Expected values from Python.** The calculator tests compare every operation with results
  computed by Python's integers, which are exact at any size.
- **Every calculator agrees.** Seeded random integers, skewed towards runs of nines, powers of
  ten, and their neighbours (the edges of nine-digit limbs), go through every available
  calculator, and the results must match digit for digit.
- **The rare branch is covered.** Random input almost never makes algorithm D overestimate a
  quotient digit and add the divisor back, so the tests include inputs built to do exactly that.
- **Laws hold.** Property tests check commutativity, associativity, distributivity, inverse
  operations, remainders, rounding bounds, and square-root brackets, and compare division with
  BCMath.
- **Each backend in CI.** The whole suite runs with GMP, with BCMath alone, and with neither.

## Benchmarks

PHPBench, PHP 8.3 with OPcache, in Docker on an Apple M3 laptop; mode of 5 iterations of 1,000
revolutions. The machine was not idle, so compare the rows rather than the absolute numbers.
"Divide" squares the first operand and divides the result by the second.

| Operation | Digits | Native | GMP | BCMath |
| --- | --- | --- | --- | --- |
| Multiply | 10 | 1.9 µs | 0.6 µs | 0.5 µs |
| Multiply | 100 | 10 µs | 1.8 µs | 3.9 µs |
| Multiply | 1,000 | 461 µs | 18 µs | 85 µs |
| Divide | 10 | 4.8 µs | 1.0 µs | 1.3 µs |
| Divide | 100 | 22 µs | 2.9 µs | 48 µs |
| Divide | 1,000 | 952 µs | 32 µs | 6,033 µs |

GMP is the fastest everywhere. At the sizes of money, BCMath comes close; for long divisions it
is slower than the native engine, so code that divides numbers with hundreds of digits on a
host without GMP may want to plug in `NativeCalculator`.

## License

MIT, see [LICENSE](LICENSE).
