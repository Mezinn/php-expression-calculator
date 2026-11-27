<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Syntax\Span;
use Mezinn\ExpressionCalculator\Syntax\SyntaxError;

it('tells where the error is and why, apart from the message', function (): void {
    $error = SyntaxError::unexpectedCharacter("1 +\n  a & b", new Span(8, 9), '&');

    expect($error->reason())->toBe('Unexpected character "&"')
        ->and($error->expression())->toBe("1 +\n  a & b")
        ->and($error->span())->toEqual(new Span(8, 9))
        ->and($error->line())->toBe(2)
        ->and($error->column())->toBe(5)
        ->and($error->getMessage())->toBe(<<<'TEXT'
            Unexpected character "&" at line 2, column 5. Use "&&" or "and".

                  a & b
                    ^
            TEXT);
});
