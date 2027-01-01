<?php

declare(strict_types=1);

namespace Enlivy\Tests\Examples;

/** The reads of an example, `$invoice->number` or `$row['number']`, each written so that it is checked when it runs. */
final class Reads
{
    /** What is no answer of the API: the clients, and the example's own class. */
    private const array NO_ANSWER = ['$client', '$portal', '$enlivy', '$this'];

    /** @var list<\PhpToken> */
    private array $tokens;

    private int $at = 0;

    /** @var list<string> */
    private array $names = [];

    private readonly string $code;

    public function __construct(string $code)
    {
        $this->tokens = \PhpToken::tokenize("<?php {$code}");
        $this->at = 1;
        $this->code = $this->rewritten(null);
    }

    public function code(): string
    {
        return $this->code;
    }

    /** @return list<string> The names it reads, run or not */
    public function names(): array
    {
        return array_values(array_unique($this->names));
    }

    /** From here to the closing bracket, or to the end. */
    private function rewritten(?string $closing): string
    {
        $code = '';

        while (isset($this->tokens[$this->at]) && !self::isBracket($this->tokens[$this->at], $closing)) {
            $token = $this->tokens[$this->at++];
            $code .= match (true) {
                $token->is(T_VARIABLE) => $this->chain($token->text),
                $token->is(T_CURLY_OPEN) || self::isBracket($token, '(', '[', '{') => $this->bracket($token->text),
                default => $token->text,
            };
        }

        return $code;
    }

    /** A bracket of the code, and none written in a text. */
    private static function isBracket(\PhpToken $token, ?string ...$brackets): bool
    {
        return $token->id < 256 && in_array($token->text, $brackets, true);
    }

    private function bracket(string $opening): string
    {
        $closing = strtr($opening, ['(' => ')', '[' => ']', '{' => '}']);
        $within = $this->rewritten($closing);
        $this->at++;

        return $opening . $within . $closing;
    }

    /** A variable and what is read of it in turn, to the first call. */
    private function chain(string $variable): string
    {
        $plain = $code = $variable;
        $isAnswer = !in_array($variable, self::NO_ANSWER, true);

        while ($isAnswer && isset($this->tokens[$this->at + 1])) {
            [$token, $next] = [$this->tokens[$this->at], $this->tokens[$this->at + 1]];
            $after = $this->tokens[$this->at + 2]->text ?? '';
            $isProperty = $token->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR]) && $next->is(T_STRING) && $after !== '(';
            $isKey = self::isBracket($token, '[') && $next->is(T_CONSTANT_ENCAPSED_STRING) && $after === ']';
            $isPlace = self::isBracket($token, '[') && $next->is([T_LNUMBER, T_VARIABLE]) && $after === ']';

            if (!$isProperty && !$isKey && !$isPlace) {
                break;
            }

            $this->at += $isProperty ? 2 : 3;
            $name = $isProperty ? "'{$next->text}'" : $next->text;
            $checked = $isPlace ? $name : '\\' . StandIns::class . "::reading({$plain} ?? null, {$name})";
            $code .= $isProperty ? "{$token->text}{{$checked}}" : "[{$checked}]";
            $plain .= $token->text . $next->text . ($isProperty ? '' : ']');

            if (!$isPlace) {
                $this->names[] = trim($name, '\'"');
            }
        }

        return $code;
    }
}
