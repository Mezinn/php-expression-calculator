# Exact numbers, money, and expressions for PHP

[![CI](https://github.com/mezinn/php-expression-calculator/actions/workflows/ci.yml/badge.svg)](https://github.com/mezinn/php-expression-calculator/actions/workflows/ci.yml)

Three small packages for PHP 8.3+, each doing one thing, and none using a float:

| Package | Does | Needs |
| --- | --- | --- |
| [mezinn/number](packages/number) | Integers and decimals of any size, on its own engine in plain PHP, or on GMP or BCMath | nothing |
| [mezinn/money](packages/money) | Exact money in ISO 4217 currencies, rounded only when asked | mezinn/number |
| [mezinn/expression-calculator](packages/expression) | Formulas such as `(price * qty) * (1 + vat) - discount`, evaluated exactly, with errors that point at the problem | mezinn/number, mezinn/money |

```php
use Mezinn\ExpressionCalculator\Expression;
use Mezinn\Money\Money;

Expression::evaluate('round((price * qty) * (1 + vat) - discount)', [
    'price' => Money::of('19.99', 'EUR'),
    'qty' => 3,
    'vat' => '0.19',
    'discount' => Money::of('5', 'EUR'),
]);
// Money 66.36 EUR
```

## How it is put together

The repository is a monorepo, like Symfony's components. Each package in `packages/` has its own
`composer.json`, README, and tests, and depends only on the packages below it; the root
`composer.json` replaces them all, so they are developed and checked together. Dependencies only
point downwards, from expressions to money to numbers, and Deptrac fails the build otherwise.

Each package is strict in the same way: `declare(strict_types=1)` everywhere, `final` and
`readonly` classes, PHPStan at max level with strict rules, Pint, Pest with architecture tests,
and seeded property tests. CI runs everything on PHP 8.3, 8.4, and 8.5, with the lowest
allowed dependencies, and with GMP, with BCMath, and with neither.

## Development

```bash
composer check   # Pint, PHPStan, Deptrac, and Pest over every package, as CI runs them
composer bench   # PHPBench
```

Every commit in the history passes `composer check` on its own.

## License

MIT, see [LICENSE](LICENSE).
