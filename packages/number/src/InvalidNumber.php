<?php

declare(strict_types=1);

namespace Mezinn\Number;

use InvalidArgumentException;

final class InvalidNumber extends InvalidArgumentException implements NumberException
{
    private const int EXCERPT_LENGTH = 40;

    /**
     * @param string $kind what the value should have been, such as "an integer"
     */
    public static function fromString(string $value, string $kind): self
    {
        return new self(sprintf('"%s" is not %s.', self::excerpt($value), $kind));
    }

    public static function tooManyDigits(int $limit): self
    {
        return new self(sprintf('Numbers may have at most %d digits.', $limit));
    }

    /**
     * Keeps untrusted input readable and bounded in messages and logs.
     */
    private static function excerpt(string $value): string
    {
        $excerpt = mb_strlen($value) > self::EXCERPT_LENGTH
            ? mb_substr($value, 0, self::EXCERPT_LENGTH) . '…'
            : $value;

        return addcslashes($excerpt, "\0..\37\"\\");
    }
}
