<?php

declare(strict_types=1);

namespace Mezinn\Number;

/**
 * How to round a result that does not fit: to fewer decimal places, or to a whole quotient.
 */
enum RoundingMode
{
    /**
     * Refuses to round: an inexact result throws RoundingNecessary.
     */
    case Unnecessary;

    /**
     * Away from zero: 1.21 → 1.3, -1.21 → -1.3.
     */
    case Up;

    /**
     * Towards zero, that is, truncation: 1.29 → 1.2, -1.29 → -1.2.
     */
    case Down;

    /**
     * Towards positive infinity: 1.21 → 1.3, -1.29 → -1.2.
     */
    case Ceiling;

    /**
     * Towards negative infinity: 1.29 → 1.2, -1.21 → -1.3.
     */
    case Floor;

    /**
     * To the nearest neighbour, ties away from zero: 1.25 → 1.3, -1.25 → -1.3. What most people
     * mean by rounding.
     */
    case HalfUp;

    /**
     * To the nearest neighbour, ties towards zero: 1.25 → 1.2, -1.25 → -1.2.
     */
    case HalfDown;

    /**
     * To the nearest neighbour, ties towards positive infinity: 1.25 → 1.3, -1.25 → -1.2.
     */
    case HalfCeiling;

    /**
     * To the nearest neighbour, ties towards negative infinity: 1.25 → 1.2, -1.25 → -1.3.
     */
    case HalfFloor;

    /**
     * To the nearest neighbour, ties to the even neighbour: 1.25 → 1.2, 1.35 → 1.4. Also known as
     * banker's rounding; over many operations it does not drift upwards.
     */
    case HalfEven;

    /**
     * Whether an inexact result rounds away from zero. Integer and Decimal call it with what they
     * drop; so can any number type built on this package.
     *
     * @param -1|1 $sign the sign of the exact result
     * @param -1|0|1 $half how the dropped part compares with half a unit: below, equal, or above
     * @param bool $odd whether the result truncated towards zero is odd
     *
     * @throws RoundingNecessary for Unnecessary, which allows no rounding
     */
    public function roundsAwayFromZero(int $sign, int $half, bool $odd): bool
    {
        return match ($this) {
            self::Unnecessary => throw RoundingNecessary::inexact(),
            self::Up => true,
            self::Down => false,
            self::Ceiling => $sign > 0,
            self::Floor => $sign < 0,
            self::HalfUp => $half >= 0,
            self::HalfDown => $half > 0,
            self::HalfCeiling => $half > 0 || ($half === 0 && $sign > 0),
            self::HalfFloor => $half > 0 || ($half === 0 && $sign < 0),
            self::HalfEven => $half > 0 || ($half === 0 && $odd),
        };
    }
}
