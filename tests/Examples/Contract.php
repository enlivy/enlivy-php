<?php

declare(strict_types=1);

namespace Enlivy\Tests\Examples;

use Enlivy\HttpClient\HttpRequest;

/** Holds a request to contract.json: the operation, its fields, the ones it requires and the values each takes. */
final class Contract
{
    private const array EMPTY = [null, '', []];

    /** Read by every list, and named by the contract on a few alone. */
    private const array ON_EVERY_LIST = ['order_by' => ['type' => 'string'], 'q_in' => ['type' => 'array'], 'include_meta' => ['type' => 'array', 'one' => true]];

    /** @var array<string, array{query?: array<string, array<string, mixed>>, body?: array<string, array<string, mixed>>}> */
    private array $operations;

    /** @var array<string, string> The pattern of each operation, the one with the fewest placeholders first */
    private array $patterns = [];

    /** @var array<string, mixed> What is checked now, whole, for a condition that names another field */
    private array $given = [];

    private bool $isUpdate = false;

    /** @param list<string> $leftOut What the path of an operation outside the contract begins with */
    public function __construct(string $file, private readonly array $leftOut)
    {
        $this->operations = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR)['operations'];
        $names = array_keys($this->operations);
        usort($names, static fn(string $one, string $other): int => substr_count($one, '{') <=> substr_count($other, '{'));

        foreach ($names as $name) {
            $this->patterns[$name] = self::pattern($name) . '$~';
        }
    }

    public function operation(HttpRequest $request): ?string
    {
        $called = $request->method . ' ' . parse_url($request->url, PHP_URL_PATH);

        return array_key_first(array_filter($this->patterns, static fn(string $pattern): bool => preg_match($pattern, $called) === 1));
    }

    /** @return list<string> Why the API would refuse the request */
    public function refusals(HttpRequest $request): array
    {
        $url = parse_url($request->url);
        $name = $this->operation($request);

        if ($name === null) {
            $isLeftOut = array_filter($this->leftOut, static fn(string $path): bool => preg_match(self::pattern($path) . '(/|$)~', $url['path']) === 1) !== [];

            return $isLeftOut ? [] : ["{$request->method} {$url['path']}: no such operation"];
        }

        $this->isUpdate = $request->method === 'PUT';
        parse_str($url['query'] ?? '', $query);
        $body = $request->multipart === null ? json_decode($request->body ?? '[]', true) : self::nested($request->multipart);

        return array_map(static fn(string $refusal): string => "{$name}: {$refusal}", [
            ...$this->fieldsRefused($query, ($this->operations[$name]['query'] ?? []) + (isset($this->operations[$name]['query']['page']) ? self::ON_EVERY_LIST : [])),
            ...$this->fieldsRefused($body, $this->operations[$name]['body'] ?? []),
        ]);
    }

    /**
     * @param array<string, mixed> $given
     * @param array<string, array<string, mixed>> $fields
     * @return list<string>
     */
    private function fieldsRefused(array $given, array $fields): array
    {
        $this->given = $given;

        return $this->objectRefused($given, $fields, '');
    }

    /**
     * @param array<int|string, mixed> $given
     * @param array<string, array<string, mixed>> $fields
     * @return list<string>
     */
    private function objectRefused(array $given, array $fields, string $at): array
    {
        $refusals = [];

        foreach (array_keys(array_diff_key($given, $fields)) as $name) {
            $refusals[] = "{$at}{$name} is not a field";
        }

        foreach ($fields as $name => $field) {
            $isGiven = array_key_exists($name, $given);

            $isRequired = ($field['required'] ?? false) || $this->isMet('required', $field, $at . $name) || $this->isMet('present', $field, $at . $name);

            if (!$isGiven && $isRequired) {
                $refusals[] = "{$at}{$name} is required";
            }

            if ($isGiven) {
                $refusals = [...$refusals, ...$this->valueRefused($given[$name], $field, $at . $name)];
            }
        }

        return $refusals;
    }

    /**
     * @param array<string, mixed> $field
     * @return list<string>
     */
    private function valueRefused(mixed $value, array $field, string $at): array
    {
        $isEmpty = in_array($value, self::EMPTY, true);

        if ($isEmpty && $this->isMet('required', $field, $at)) {
            return ["{$at} is required"];
        }

        if ($value === null) {
            return ($field['nullable'] ?? false) ? [] : ["{$at} takes no null"];
        }

        if (!$isEmpty && $this->isMet('refused', $field, $at)) {
            return ["{$at} is refused beside what else is given: " . implode(' ', $field['when'])];
        }

        $value = is_string($value) && (($field['one'] ?? false) || $at === 'include') ? explode(',', $value) : $value;

        if (!self::isOfType($value, $field['type'], isset($field['items']))) {
            return ["{$at} is not of the type {$field['type']}"];
        }

        if (isset($field['enum']) && !in_array((string) $value, array_map(strval(...), $field['enum']), true)) {
            return ["{$at} takes no '{$value}', only " . implode(', ', $field['enum'])];
        }

        $refusals = isset($field['properties']) ? $this->objectRefused($value, $field['properties'], "{$at}.") : [];
        $each = $field['items'] ?? $field['values'] ?? null;

        foreach ($each !== null && !isset($field['properties']) ? $value : [] as $key => $item) {
            $refusals = [...$refusals, ...$this->valueRefused($item, $each, "{$at}.{$key}")];
        }

        return $refusals;
    }

    private static function isOfType(mixed $value, string $type, bool $hasItems): bool
    {
        return match ($type) {
            'array' => is_array($value) && (array_is_list($value) || !$hasItems),
            'object' => is_array($value) && ($value === [] || !array_is_list($value)),
            'integer', 'number' => is_numeric($value),
            'boolean' => in_array($value, [true, false, '0', '1', 'true', 'false'], true),
            'file' => $value instanceof \CURLFile || $value instanceof \CURLStringFile,
            'mixed' => true,
            default => is_scalar($value),
        };
    }

    /**
     * @param 'required'|'present'|'refused' $wanted A field that must be present may be empty
     * @param array<string, mixed> $field
     */
    private function isMet(string $wanted, array $field, string $at): bool
    {
        return array_filter($field['when'] ?? [], function (string $condition) use ($wanted, $at): bool {
            [$effect, $rules] = self::rulesOf($condition);

            return $effect === $wanted && array_filter($rules, fn(array $rule): bool => !$this->holds($rule[0], $rule[1], $at)) === [];
        }) !== [];
    }

    /**
     * What a condition does, and the rules that hold together when it does. One is written as a rule of the API,
     * `required_if:type,a`, or as a text that names its fields, "required without `a`, unless `b` is `c`".
     *
     * @return array{string, list<array{string, list<string>}>}
     */
    private static function rulesOf(string $condition): array
    {
        if (preg_match('/^(?<effect>required|present|missing|prohibited|prohibits)_?(?<word>\w*):(?<named>\S+)$/', $condition, $rule) === 1) {
            $effect = in_array($rule['effect'], ['required', 'present'], true) ? $rule['effect'] : 'refused';

            return [$effect, [[$rule['word'] === '' ? 'with' : $rule['word'], explode(',', $rule['named'])]]];
        }

        $clause = '(?:with|without|when|unless|and) `[^`]+`(?: is `[^`]+`(?:(?:,| or) `[^`]+`)*)?';

        if (preg_match("/^(required|refused)((?:,? {$clause})+)$/", $condition, $text) !== 1) {
            return ['', []];
        }

        preg_match_all("/{$clause}/", $text[2], $clauses);
        $rules = [];

        foreach ($clauses[0] as $clause) {
            $word = strtok($clause, ' ');
            $word = $word === 'and' ? $rules[array_key_last($rules)][0] : $word;
            preg_match_all('/`([^`]+)`/', $clause, $named);
            $rules[] = [$word === 'when' ? 'if' : $word, $named[1]];
        }

        return [$text[1], $rules];
    }

    /** @param list<string> $named A field and the values asked of it, or only fields */
    private function holds(string $word, array $named, string $at): bool
    {
        if (!in_array($word, ['if', 'unless'], true)) {
            $isFilled = array_map(fn(string $name): bool => !in_array($this->valueAt($name, $at), self::EMPTY, true), $named);

            return match ($word) {
                'with' => in_array(true, $isFilled, true),
                'with_all' => !in_array(false, $isFilled, true),
                'without' => in_array(false, $isFilled, true),
                'without_all' => !in_array(true, $isFilled, true),
                default => false,
            };
        }

        $value = $this->valueAt($named[0], $at);

        // An update is judged by the stored value of a field it does not send
        if ($this->isUpdate && $value === null) {
            return false;
        }

        $text = is_bool($value) ? var_export($value, true) : (string) (is_scalar($value) ? $value : '');

        return in_array($text, array_slice($named, 1), true) === ($word === 'if');
    }

    /** The value of a field a condition names, where each `*` is the item the condition is checked on. */
    private function valueAt(string $name, string $at): mixed
    {
        $keys = explode('.', $at);
        $value = $this->given;

        foreach (explode('.', $name) as $depth => $key) {
            $value = is_array($value) ? $value[$key === '*' ? ($keys[$depth] ?? '') : $key] ?? null : null;
        }

        return $value;
    }

    private static function pattern(string $path): string
    {
        return '~^' . preg_replace('~\\\\\\{[^}]+\\\\}~', '[^/]+', preg_quote($path, '~'));
    }

    /**
     * @param array<int|string, mixed> $parts The fields of an upload, each under its full name
     * @return array<string, mixed>
     */
    private static function nested(array $parts): array
    {
        $query = implode('&', array_map(static fn(int|string $name): string => rawurlencode((string) $name) . '=' . rawurlencode((string) $name), array_keys($parts)));
        parse_str($query, $nested);
        array_walk_recursive($nested, static function (mixed &$value) use ($parts): void {
            $value = $parts[$value];
        });

        return $nested;
    }
}
