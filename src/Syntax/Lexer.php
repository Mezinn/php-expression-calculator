<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax;

use LogicException;
use RuntimeException;

/**
 * Splits an expression into tokens, each with its span in the source.
 *
 * Every valid token is ASCII, so offsets count bytes and characters alike up to the first
 * character that is not, which is where the lexer stops with a SyntaxError.
 */
final readonly class Lexer
{
    private const string PATTERN = <<<'REGEX'
        /\G(?:
            (?<space>[\ \t\r\n]+)
          | (?<number>\d+(?:\.\d+)?)
          | (?<name>[A-Za-z_]\w*)
          | (?<symbol>==|!=|<=|>=|&&|\|\||[-+*\/%^(),?:<>!])
        )/Ax
        REGEX;

    private const array KEYWORDS = [
        'and' => TokenType::And,
        'or' => TokenType::Or,
        'not' => TokenType::Not,
        'true' => TokenType::True,
        'false' => TokenType::False,
    ];

    private const array SYMBOLS = [
        '+' => TokenType::Plus,
        '-' => TokenType::Minus,
        '*' => TokenType::Star,
        '/' => TokenType::Slash,
        '%' => TokenType::Percent,
        '^' => TokenType::Caret,
        '==' => TokenType::Equal,
        '!=' => TokenType::NotEqual,
        '<' => TokenType::Less,
        '<=' => TokenType::LessOrEqual,
        '>' => TokenType::Greater,
        '>=' => TokenType::GreaterOrEqual,
        '&&' => TokenType::And,
        '||' => TokenType::Or,
        '!' => TokenType::Not,
        '?' => TokenType::Question,
        ':' => TokenType::Colon,
        ',' => TokenType::Comma,
        '(' => TokenType::LeftParenthesis,
        ')' => TokenType::RightParenthesis,
    ];

    /**
     * @return non-empty-list<Token> the tokens, always ending with an End token
     *
     * @throws SyntaxError at the first character that does not start a token
     */
    public function tokenize(string $expression): array
    {
        $tokens = [];
        $offset = 0;
        $length = mb_strlen($expression);

        while ($offset < $length) {
            $matched = preg_match(self::PATTERN, $expression, $match, PREG_UNMATCHED_AS_NULL, $offset);

            if ($matched === false) {
                throw new RuntimeException(preg_last_error_msg());
            }

            if ($matched === 0) {
                throw $this->unexpectedCharacter($expression, $offset);
            }

            $text = $match[0];
            $span = new Span($offset, $offset + mb_strlen($text));
            $offset = $span->end;

            if ($match['number'] !== null && $offset < $length && $expression[$offset] === '.') {
                throw SyntaxError::missingFraction($expression, new Span($offset, $offset + 1));
            }

            $type = match (true) {
                $match['space'] !== null => null,
                $match['number'] !== null => TokenType::Number,
                $match['name'] !== null => self::KEYWORDS[$text] ?? TokenType::Name,
                default => self::SYMBOLS[$text] ?? throw new LogicException(sprintf('No token type for "%s".', $text)),
            };

            if ($type !== null) {
                $tokens[] = new Token($type, $text, $span);
            }
        }

        $tokens[] = new Token(TokenType::End, '', new Span($length, $length));

        return $tokens;
    }

    private function unexpectedCharacter(string $expression, int $byteOffset): SyntaxError
    {
        $offset = mb_strlen(mb_strcut($expression, 0, $byteOffset));
        $character = mb_substr(mb_strcut($expression, $byteOffset), 0, 1);

        return SyntaxError::unexpectedCharacter($expression, new Span($offset, $offset + 1), $character);
    }
}
