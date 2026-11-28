<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax;

final readonly class Token
{
    public function __construct(
        public TokenType $type,
        public string $text,
        public Span $span,
    ) {}

    /**
     * How error messages refer to the token: "the end of the expression" or the quoted text.
     */
    public function describe(): string
    {
        return $this->type === TokenType::End ? 'the end of the expression' : sprintf('"%s"', $this->text);
    }
}
