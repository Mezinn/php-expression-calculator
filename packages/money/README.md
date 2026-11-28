# mezinn/money

Exact money for PHP 8.3+, on [mezinn/number](../number). It does one thing: amounts in a
currency, kept exact until you round them.

```php
use Mezinn\Money\Money;
use Mezinn\Number\Decimal;
use Mezinn\Number\RoundingMode;

$net = Money::of('19.99', 'EUR');
$gross = $net->multipliedBy(Decimal::of('1.19'));   // 23.7881 EUR: nothing is rounded yet

$gross->rounded(RoundingMode::HalfUp);              // 23.79 EUR
Money::of('100', 'EUR')->allocate(1, 1, 1);         // 33.34, 33.33, and 33.33 EUR
$net->plus(Money::of('5', 'USD'));                  // throws CurrencyMismatch
```

## Install

```bash
composer require mezinn/money
```

## Rules

- **One currency at a time.** Money adds to, subtracts from, and compares with money in the
  same currency; the same code with different minor units counts as a different currency.
- **Numbers multiply and divide.** Money is multiplied and divided by `Decimal`s, never by
  floats, ints, or strings.
- **Rounding happens once.** Arithmetic keeps every digit, so a long calculation rounds at the
  end instead of drifting by a cent at every step. `rounded()` rounds to the currency's minor
  unit, or to the places you give it.
- **At least the minor unit.** An amount always has at least as many decimal places as its
  currency: `Money::of(5, 'EUR')` is `5.00 EUR`.
- **Nothing lost when splitting.** `allocate()` and `split()` give every party its share
  rounded towards zero, then hand the units left over to the parties that lost the most,
  so the parts always add up to the whole.

`Currency::of()` knows the active ISO 4217 currencies and their minor units: EUR has 2, JPY
has 0, and KWD has 3. For anything else, such as a token with 8 decimal places, create a
`Currency` with its code and fraction digits.

Every exception the package throws implements `MoneyException`.

## License

MIT, see [LICENSE](LICENSE).
