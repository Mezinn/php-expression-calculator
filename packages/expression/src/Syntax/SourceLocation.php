<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax;

/**
 * Where a span is in an expression, and how to show it: the line with a caret under the span,
 * shortened around it when the line is long.
 */
final readonly class SourceLocation
{
    private const int MAX_WIDTH = 72;

    private const int CONTEXT_BEFORE = 24;

    private function __construct(
        public int $line,
        public int $column,
        private bool $multiline,
        private string $excerpt,
        private int $caretOffset,
        private int $caretLength,
    ) {}

    public static function of(string $expression, Span $span): self
    {
        $before = mb_substr($expression, 0, $span->start);
        $newline = mb_strrpos($before, "\n");
        $lineStart = $newline === false ? 0 : $newline + 1;
        $lineEnd = mb_strpos($expression, "\n", $lineStart);
        $lineEnd = $lineEnd === false ? mb_strlen($expression) : $lineEnd;

        // One character per character, so the caret stays aligned.
        $text = preg_replace('/[\x00-\x1F\x7F]/', ' ', mb_substr($expression, $lineStart, $lineEnd - $lineStart)) ?? '';
        $offset = $span->start - $lineStart;
        $length = max(1, min($span->end, $lineEnd) - $span->start);

        $location = new self(
            line: mb_substr_count($before, "\n") + 1,
            column: $offset + 1,
            multiline: str_contains($expression, "\n"),
            excerpt: $text,
            caretOffset: $offset,
            caretLength: $length,
        );

        return mb_strlen($text) > self::MAX_WIDTH ? $location->shortened() : $location;
    }

    /**
     * "Unknown variable "vat" at column 18." with the hint, if any, and the excerpt with a caret.
     */
    public function describe(string $reason, ?string $hint = null): string
    {
        $where = $this->multiline
            ? sprintf('line %d, column %d', $this->line, $this->column)
            : sprintf('column %d', $this->column);

        return sprintf(
            "%s at %s.%s\n\n    %s\n    %s%s",
            str_ends_with($reason, '.') ? mb_substr($reason, 0, -1) : $reason,
            $where,
            $hint === null ? '' : ' ' . $hint,
            $this->excerpt,
            str_repeat(' ', $this->caretOffset),
            str_repeat('^', $this->caretLength),
        );
    }

    private function shortened(): self
    {
        $length = mb_strlen($this->excerpt);
        $from = max(0, min($this->caretOffset - self::CONTEXT_BEFORE, $length - self::MAX_WIDTH));
        $prefix = $from > 0 ? '…' : '';
        $suffix = $from + self::MAX_WIDTH < $length ? '…' : '';
        $offset = $this->caretOffset - $from + mb_strlen($prefix);

        return new self(
            line: $this->line,
            column: $this->column,
            multiline: $this->multiline,
            excerpt: $prefix . mb_substr($this->excerpt, $from, self::MAX_WIDTH) . $suffix,
            caretOffset: $offset,
            caretLength: max(1, min($this->caretLength, self::MAX_WIDTH + mb_strlen($prefix) - $offset)),
        );
    }
}
