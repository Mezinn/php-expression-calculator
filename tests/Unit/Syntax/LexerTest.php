<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Syntax\Lexer;
use Mezinn\ExpressionCalculator\Syntax\SyntaxError;
use Mezinn\ExpressionCalculator\Syntax\Token;
use Mezinn\ExpressionCalculator\Syntax\TokenType;

/**
 * @return list<string> each token as "Type text"
 */
function tokens(string $expression): array
{
    return array_map(
        static fn(Token $token): string => $token->text === '' ? $token->type->name : "{$token->type->name} {$token->text}",
        (new Lexer())->tokenize($expression),
    );
}

it('splits an expression into tokens', function (): void {
    expect(tokens('(price * qty) * (1 + vat) - discount'))->toBe([
        'LeftParenthesis (',
        'Name price',
        'Star *',
        'Name qty',
        'RightParenthesis )',
        'Star *',
        'LeftParenthesis (',
        'Number 1',
        'Plus +',
        'Name vat',
        'RightParenthesis )',
        'Minus -',
        'Name discount',
        'End',
    ]);
});

it('knows every operator', function (string $symbol, TokenType $type): void {
    expect((new Lexer())->tokenize("a {$symbol} b")[1]->type)->toBe($type);
})->with([
    ['+', TokenType::Plus],
    ['-', TokenType::Minus],
    ['*', TokenType::Star],
    ['/', TokenType::Slash],
    ['%', TokenType::Percent],
    ['^', TokenType::Caret],
    ['==', TokenType::Equal],
    ['!=', TokenType::NotEqual],
    ['<', TokenType::Less],
    ['<=', TokenType::LessOrEqual],
    ['>', TokenType::Greater],
    ['>=', TokenType::GreaterOrEqual],
    ['&&', TokenType::And],
    ['and', TokenType::And],
    ['||', TokenType::Or],
    ['or', TokenType::Or],
    ['!', TokenType::Not],
    ['not', TokenType::Not],
    ['?', TokenType::Question],
    [':', TokenType::Colon],
    [',', TokenType::Comma],
]);

it('reads numbers, names and keywords', function (): void {
    expect(tokens('19.99 007 _total2 true false True andy'))->toBe([
        'Number 19.99',
        'Number 007',
        'Name _total2',
        'True true',
        'False false',
        'Name True',
        'Name andy',
        'End',
    ]);
});

it('takes the longest operator', function (): void {
    expect(tokens('a<=b!=!c'))->toBe(['Name a', 'LessOrEqual <=', 'Name b', 'NotEqual !=', 'Not !', 'Name c', 'End']);
});

it('records where each token is', function (): void {
    $spans = array_map(
        static fn(Token $token): array => [$token->span->start, $token->span->end],
        (new Lexer())->tokenize(" 12.5 *\n\tx "),
    );

    expect($spans)->toBe([[1, 5], [6, 7], [9, 10], [11, 11]]);
});

it('ends an empty expression right away', function (string $expression): void {
    expect(tokens($expression))->toBe(['End']);
})->with(['', "  \t\n "]);

it('points at a character that does not start a token', function (string $expression, int $column, string $message): void {
    try {
        (new Lexer())->tokenize($expression);
        $this->fail('No SyntaxError');
    } catch (SyntaxError $error) {
        expect($error->column())->toBe($column)
            ->and($error->getMessage())->toStartWith($message);
    }
})->with([
    ['price & qty', 7, 'Unexpected character "&" at column 7. Use "&&" or "and".'],
    ['a | b', 3, 'Unexpected character "|" at column 3. Use "||" or "or".'],
    ['a = b', 3, 'Unexpected character "=" at column 3. Use "==" to compare.'],
    ['.5 * 2', 1, 'Unexpected character "." at column 1. Numbers need a digit before the decimal point, such as 0.5.'],
    ['1 + $x', 5, 'Unexpected character "$" at column 5.'],
    ['20 € + 1', 4, 'Unexpected character "€" at column 4.'],
    ['€ + 1', 1, 'Unexpected character "€" at column 1.'],
    ["a\0b", 2, 'Unexpected character "\000" at column 2.'],
]);

it('refuses numbers that end with a decimal point', function (string $expression): void {
    expect(fn(): array => (new Lexer())->tokenize($expression))
        ->toThrow(SyntaxError::class, 'Expected digits after the decimal point at column 3.');
})->with(['10. + 1', '10.']);
