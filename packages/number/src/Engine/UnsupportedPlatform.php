<?php

declare(strict_types=1);

namespace Mezinn\Number\Engine;

use LogicException;
use Mezinn\Number\NumberException;

final class UnsupportedPlatform extends LogicException implements NumberException
{
    public static function requires64Bits(): self
    {
        return new self('The native calculator needs 64-bit PHP; install GMP or BCMath on 32-bit systems.');
    }

    public static function missingExtension(string $extension): self
    {
        return new self(sprintf('This calculator needs the %s extension.', $extension));
    }
}
