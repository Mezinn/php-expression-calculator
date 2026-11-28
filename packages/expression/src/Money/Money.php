<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Money;

use JsonSerializable;
use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Number\DivisionByZero;
use Mezinn\ExpressionCalculator\Number\InvalidNumber;
use Mezinn\ExpressionCalculator\Number\InvalidOperation;
use Mezinn\ExpressionCalculator\Number\MathContext;
use Mezinn\ExpressionCalculator\Number\RoundingMode;
use Mezinn\ExpressionCalculator\Number\RoundingNecessary;
use Stringable;

/**
 * An exact amount of money in one currency.
 *
 * Arithmetic never rounds behind the caller's back: 19.99 EUR × 1.19 is 23.7881 EUR until
 * rounded() is called, so a long calculation rounds once, at the end, instead of at every step.
 * The amount always has at least as many decimal places as the currency's minor unit, so 5 EUR is
 * 5.00 EUR. Mixing currencies throws CurrencyMismatch.
 */
final readonly class Money implements JsonSerializable, Stringable
{
    private function __construct(
        private Decimal $amount,
        private Currency $currency,
    ) {}

    /**
     * @throws InvalidCurrency if the code is not an ISO 4217 currency
     * @throws InvalidNumber if the amount is not a decimal number
     */
    public static function of(Decimal|int|string $amount, Currency|string $currency): self
    {
        return self::create(Decimal::of($amount), $currency instanceof Currency ? $currency : Currency::of($currency));
    }

    /**
     * Creates money from an integer number of minor units, such as cents: 1999 EUR cents is 19.99 EUR.
     *
     * @throws InvalidCurrency if the code is not an ISO 4217 currency
     */
    public static function ofMinor(int $minorUnits, Currency|string $currency): self
    {
        $currency = $currency instanceof Currency ? $currency : Currency::of($currency);
        $amount = Decimal::of($minorUnits)->dividedBy(self::minorUnitsPerUnit($currency), $currency->fractionDigits, RoundingMode::Unnecessary);

        return new self($amount, $currency);
    }

    /**
     * @throws InvalidCurrency if the code is not an ISO 4217 currency
     */
    public static function zero(Currency|string $currency): self
    {
        return self::of(0, $currency);
    }

    public function amount(): Decimal
    {
        return $this->amount;
    }

    public function currency(): Currency
    {
        return $this->currency;
    }

    /**
     * @throws CurrencyMismatch
     */
    public function plus(self $that): self
    {
        $this->assertSameCurrency($that);

        return new self($this->amount->plus($that->amount), $this->currency);
    }

    /**
     * @throws CurrencyMismatch
     */
    public function minus(self $that): self
    {
        $this->assertSameCurrency($that);

        return new self($this->amount->minus($that->amount), $this->currency);
    }

    /**
     * @throws InvalidNumber if the factor is a string that is not a decimal number
     */
    public function multipliedBy(Decimal|int|string $factor): self
    {
        return self::create($this->amount->multipliedBy($factor), $this->currency);
    }

    /**
     * Divides with the precision of $context. The result keeps at least the currency's decimal
     * places: 10.00 EUR / 4 is 2.50 EUR, 10.00 EUR / 3 is 3.33333333333333333333 EUR.
     *
     * @throws DivisionByZero
     * @throws InvalidNumber if the divisor is a string that is not a decimal number
     * @throws RoundingNecessary if the context does not allow rounding and the quotient is inexact
     */
    public function dividedBy(Decimal|int|string $divisor, MathContext $context): self
    {
        return self::create($context->divide($this->amount, Decimal::of($divisor)), $this->currency);
    }

    public function negated(): self
    {
        return new self($this->amount->negated(), $this->currency);
    }

    public function abs(): self
    {
        return new self($this->amount->abs(), $this->currency);
    }

    /**
     * Rounds to the currency's minor unit, or to $places decimal places when given: 23.7881 EUR
     * is 23.79 EUR, or 24.00 EUR with zero places.
     *
     * @throws InvalidOperation for a negative number of places
     * @throws RoundingNecessary if $rounding is Unnecessary and digits would be lost
     */
    public function rounded(RoundingMode $rounding, ?int $places = null): self
    {
        return self::create($this->amount->toScale($places ?? $this->currency->fractionDigits, $rounding), $this->currency);
    }

    /**
     * Whether the amount fits the currency's minor unit, so that it can be paid or stored as is.
     */
    public function isRounded(): bool
    {
        return $this->amount->withoutTrailingZeros()->scale() <= $this->currency->fractionDigits;
    }

    /**
     * The amount in minor units, such as cents: 19.99 EUR is 1999.
     *
     * @throws RoundingNecessary if the amount has digits beyond the minor unit; round it first
     * @throws InvalidOperation if the number of minor units does not fit a PHP integer
     */
    public function toMinorUnits(): int
    {
        return $this->amount
            ->toScale($this->currency->fractionDigits)
            ->multipliedBy(self::minorUnitsPerUnit($this->currency))
            ->toInt();
    }

    /**
     * Splits the amount by ratios without losing or inventing a minor unit: 100.00 EUR by [1, 1, 1]
     * is 33.34, 33.33 and 33.33 EUR.
     *
     * Every party first gets its share rounded towards zero; the minor units left over go to the
     * parties whose shares lost the most to that rounding, earlier parties first on a tie.
     *
     * @return non-empty-list<self> one amount per ratio, in the same order, adding up to this amount
     *
     * @throws InvalidAllocation if there are no ratios, a ratio is negative, all are zero, or the
     *                           amount is not rounded to the minor unit
     */
    public function allocate(int ...$ratios): array
    {
        if ($ratios === []) {
            throw InvalidAllocation::noRatios();
        }

        foreach ($ratios as $ratio) {
            if ($ratio < 0) {
                throw InvalidAllocation::negativeRatio($ratio);
            }
        }

        $total = array_sum($ratios);

        if ($total === 0) {
            throw InvalidAllocation::zeroRatios();
        }

        if (! $this->isRounded()) {
            throw InvalidAllocation::unrounded($this);
        }

        $perUnit = self::minorUnitsPerUnit($this->currency);
        $units = $this->amount->abs()->multipliedBy($perUnit);

        $parts = [];
        $allocated = Decimal::zero();
        foreach (array_values($ratios) as $index => $ratio) {
            $product = $units->multipliedBy($ratio);
            $share = $product->dividedBy($total, 0, RoundingMode::Down);
            $parts[] = ['index' => $index, 'share' => $share, 'remainder' => $product->remainder($total)];
            $allocated = $allocated->plus($share);
        }

        // Fewer units are left over than there are parties, so each party gets at most one.
        $ranked = $parts;
        usort($ranked, static function (array $a, array $b): int {
            $byRemainder = $b['remainder']->compareTo($a['remainder']);

            return $byRemainder !== 0 ? $byRemainder : $a['index'] <=> $b['index'];
        });

        $extra = [];
        foreach (array_slice($ranked, 0, $units->minus($allocated)->toInt()) as $part) {
            $extra[$part['index']] = true;
        }

        $sign = $this->isNegative() ? -1 : 1;

        return array_map(
            fn(array $part): self => self::create(
                $part['share']
                    ->plus(isset($extra[$part['index']]) ? 1 : 0)
                    ->multipliedBy($sign)
                    ->dividedBy($perUnit, $this->currency->fractionDigits, RoundingMode::Unnecessary),
                $this->currency,
            ),
            $parts,
        );
    }

    /**
     * Splits the amount into equal parts without losing a minor unit: 100.00 EUR in 3 parts is
     * 33.34, 33.33 and 33.33 EUR.
     *
     * @return non-empty-list<self>
     *
     * @throws InvalidAllocation if there are fewer than one part or the amount is not rounded
     */
    public function split(int $parts): array
    {
        if ($parts < 1) {
            throw InvalidAllocation::noParts($parts);
        }

        return $this->allocate(...array_fill(0, $parts, 1));
    }

    public function isSameCurrencyAs(self $that): bool
    {
        return $this->currency->equals($that->currency);
    }

    /**
     * @return -1|0|1
     */
    public function sign(): int
    {
        return $this->amount->sign();
    }

    public function isZero(): bool
    {
        return $this->amount->isZero();
    }

    public function isNegative(): bool
    {
        return $this->amount->isNegative();
    }

    public function isPositive(): bool
    {
        return $this->amount->isPositive();
    }

    /**
     * Compares amounts regardless of their scale: 19.990 EUR equals 19.99 EUR.
     *
     * @return -1|0|1
     *
     * @throws CurrencyMismatch
     */
    public function compareTo(self $that): int
    {
        $this->assertSameCurrency($that);

        return $this->amount->compareTo($that->amount);
    }

    /**
     * @throws CurrencyMismatch
     */
    public function isEqualTo(self $that): bool
    {
        return $this->compareTo($that) === 0;
    }

    /**
     * @throws CurrencyMismatch
     */
    public function isLessThan(self $that): bool
    {
        return $this->compareTo($that) < 0;
    }

    /**
     * @throws CurrencyMismatch
     */
    public function isLessThanOrEqualTo(self $that): bool
    {
        return $this->compareTo($that) <= 0;
    }

    /**
     * @throws CurrencyMismatch
     */
    public function isGreaterThan(self $that): bool
    {
        return $this->compareTo($that) > 0;
    }

    /**
     * @throws CurrencyMismatch
     */
    public function isGreaterThanOrEqualTo(self $that): bool
    {
        return $this->compareTo($that) >= 0;
    }

    /**
     * The amount and the currency code: "19.99 EUR".
     */
    public function toString(): string
    {
        return $this->amount->toString() . ' ' . $this->currency->code;
    }

    public function __toString(): string
    {
        return $this->toString();
    }

    /**
     * @return array{amount: string, currency: string}
     */
    public function jsonSerialize(): array
    {
        return ['amount' => $this->amount->toString(), 'currency' => $this->currency->code];
    }

    /**
     * Widens the amount to the currency's minor unit; never rounds.
     */
    private static function create(Decimal $amount, Currency $currency): self
    {
        if ($amount->scale() < $currency->fractionDigits) {
            $amount = $amount->toScale($currency->fractionDigits);
        }

        return new self($amount, $currency);
    }

    private static function minorUnitsPerUnit(Currency $currency): Decimal
    {
        return Decimal::of(10)->power($currency->fractionDigits);
    }

    /**
     * @throws CurrencyMismatch
     */
    private function assertSameCurrency(self $that): void
    {
        if (! $this->currency->equals($that->currency)) {
            throw CurrencyMismatch::between($this->currency, $that->currency);
        }
    }
}
