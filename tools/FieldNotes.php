<?php

declare(strict_types=1);

namespace Enlivy\Tools;

/** What a shape cannot say of its fields: what to send as some of them, and in which cases the API asks for or refuses others. */
final class FieldNotes
{
    /** How a condition of the API reads. One that is not here is written from its own name. */
    private const array WORDS = [
        'required_with' => 'required with',
        'present_with' => 'required with',
        'required_with_all' => 'required with',
        'required_without' => 'required without',
        'required_without_all' => 'required without',
        'required_if' => 'required when',
        'required_unless' => 'required unless',
        'present_if' => 'required when',
        'present_unless' => 'required unless',
        'prohibited_if' => 'refused when',
        'prohibited_unless' => 'refused unless',
        'missing_if' => 'refused when',
        'missing_unless' => 'refused unless',
        'missing_with' => 'refused with',
        'missing_with_all' => 'refused with',
        'prohibits' => 'refused with',
        'exclude_if' => 'ignored when',
        'exclude_unless' => 'ignored unless',
        'exclude_with' => 'ignored with',
        'exclude_without' => 'ignored without',
    ];

    /** What becomes of the rows a record already has. Another text is the sentence itself. */
    private const array ROWS = [
        'changed' => 'a row with the `id` of a stored one changes it, one without `id` is added beside the stored ones, and one with `id` and `_deleted` is removed. What you leave out stays',
        'kept' => 'a row with the `id` of a stored one changes it, and one without `id` is added. What you leave out is removed',
        'replaced' => 'what you send takes the place of every stored row, so send them all',
    ];

    private const string MOSTLY_REQUIRED = 'required (without \S+ )?unless ';

    private const string WITHOUT_ID = 'refused with the field of the same name without `_id`';

    private const int LONGEST_LINE = 110;

    /**
     * @param array<string, array<string, mixed>> $fields
     * @return list<string> What to send as a field whose name does not say it
     */
    public static function meanings(array $fields, string $parent = ''): array
    {
        $meanings = [];

        foreach ($fields as $name => $field) {
            $full = "{$parent}{$name}";
            $meanings = [
                ...$meanings,
                ...(isset($field['note']) ? [self::wrapped("`{$full}`: {$field['note']}")] : []),
                ...self::meanings($field['properties'] ?? [], "{$full}."),
                ...self::meanings($field['items']['properties'] ?? $field['values']['properties'] ?? [], "{$full}.*."),
            ];
        }

        return $meanings;
    }

    /**
     * @param array<string, array<string, mixed>> $fields
     * @return list<string> What an update does with the rows it is sent, once for all the lists it is the same for
     */
    public static function rows(array $fields): array
    {
        $lists = [];

        foreach (self::listsOf($fields) as $name => $rows) {
            $lists[self::ROWS[$rows] ?? $rows][] = $name;
        }

        $written = array_map(static fn(string $sentence, array $names): string => self::listed($names, 'and') . ": {$sentence}", array_keys($lists), $lists);

        return array_map(self::wrapped(...), $written);
    }

    /**
     * @param array<string, array<string, mixed>> $fields
     * @return array<string, string>
     */
    private static function listsOf(array $fields, string $parent = ''): array
    {
        $lists = [];

        foreach ($fields as $name => $field) {
            $lists += isset($field['rows']) ? ["{$parent}{$name}" => $field['rows']] : [];
            $lists += self::listsOf($field['properties'] ?? [], "{$parent}{$name}.");
            $lists += self::listsOf($field['items']['properties'] ?? [], "{$parent}{$name}.*.");
        }

        return $lists;
    }

    /**
     * What is mostly required comes first and what is required in some cases next. The fields one sentence holds for share
     * its line.
     *
     * @param array<string, array<string, mixed>> $fields
     * @return list<string>
     */
    public static function cases(array $fields): array
    {
        $conditions = self::conditionsOf($fields);
        $sentences = [];
        $together = [];

        foreach ($conditions as $field => $stated) {
            $other = self::sentWith($field, $conditions);

            if ($other === null) {
                $sentences[self::sentence($field, $stated)][] = $field;
            } elseif (!isset($together[$other])) {
                $together[$field] = self::listed([$field, $other], 'and');
            }
        }

        $ranges = array_filter($together, static fn(string $both, string $field): bool => preg_match('/_(from|to)$/', $field) === 1, ARRAY_FILTER_USE_BOTH);
        $together = [
            ...self::ofRanges(array_values($ranges)),
            ...array_map(static fn(string $both): string => "{$both} are sent together", array_values(array_diff_key($together, $ranges))),
        ];

        $written = array_map(self::line(...), array_keys($sentences), $sentences);
        $isMostlyRequired = static fn(string $line): bool => preg_match('/` (is|are) ' . self::MOSTLY_REQUIRED . '/', $line) === 1;
        $isRequired = static fn(string $line): bool => preg_match('/` (is|are) required /', $line) === 1;
        $first = array_filter($written, $isMostlyRequired);
        $next = array_filter(array_diff($written, $first), $isRequired);

        return array_map(self::wrapped(...), [...$first, ...$next, ...$together, ...array_diff($written, $first, $next)]);
    }

    /** @param array<string, mixed> $field */
    public static function isMostlyRequired(array $field): bool
    {
        return preg_grep('/^' . self::MOSTLY_REQUIRED . '/', array_map(self::condition(...), $field['when'] ?? [])) !== [];
    }

    /**
     * @param array<string, array<string, mixed>> $fields
     * @return array<string, list<string>> By the full name of the field; a field beside it is named alone
     */
    private static function conditionsOf(array $fields, string $parent = ''): array
    {
        $conditions = [];

        foreach ($fields as $name => $field) {
            $full = $parent === '' ? (string) $name : "{$parent}.{$name}";
            $stated = array_filter($field['when'] ?? [], static fn(string $condition): bool => $condition !== "required_with:{$parent}");
            $named = $parent === '' ? $stated : str_replace("{$parent}.", '', $stated);
            $conditions += $named === [] ? [] : [$full => array_values($named)];
            $conditions += self::conditionsOf($field['properties'] ?? [], $full);
            $conditions += self::conditionsOf($field['items']['properties'] ?? $field['values']['properties'] ?? [], "{$full}.*");
        }

        return $conditions;
    }

    /**
     * The field beside this one, when each is required with the other and nothing else is said of them.
     *
     * @param array<string, list<string>> $conditions
     */
    private static function sentWith(string $field, array $conditions): ?string
    {
        [$parent, $name] = self::split($field);

        if (preg_match('/^required_with:([^,]+)$/', $conditions[$field][0], $with) !== 1 || count($conditions[$field]) > 1) {
            return null;
        }

        $other = $parent . $with[1];

        return ($conditions[$other] ?? []) === ["required_with:{$name}"] ? $other : null;
    }

    /**
     * @param list<string> $ranges
     * @return list<string>
     */
    private static function ofRanges(array $ranges): array
    {
        return match (count($ranges)) {
            0 => [],
            1 => ["send both {$ranges[0]}, or neither: one alone is refused"],
            default => ['send both ends of a range, or neither: one alone is refused. They are ' . implode(', ', $ranges)],
        };
    }

    /** The name under which the record itself is sent in place of its id. */
    private static function recordOf(string $field): ?string
    {
        $name = self::split($field)[1];

        if (!str_ends_with($name, '_id')) {
            return null;
        }

        return substr($name, 0, -strlen('_id'));
    }

    /** @return array{string, string} */
    private static function split(string $field): array
    {
        $start = strrpos($field, '.');
        $length = $start === false ? 0 : $start + 1;

        return [substr($field, 0, $length), substr($field, $length)];
    }

    /** @param list<string> $fields */
    private static function line(string $sentence, array $fields): string
    {
        $names = self::listed($fields, 'and');

        if ($sentence === self::WITHOUT_ID && count($fields) === 1) {
            return "{$names} is refused with `" . self::recordOf($fields[0]) . '`';
        }

        if (count($fields) === 1) {
            return "{$names} is {$sentence}";
        }

        $isOfEach = preg_match('/^(required|refused|ignored|taken) /', $sentence) !== 1;

        return "{$names} are " . ($isOfEach ? 'each ' : '') . $sentence;
    }

    private static function wrapped(string $line): string
    {
        return wordwrap($line, self::LONGEST_LINE, "\n  ");
    }

    /** @param list<string> $conditions */
    private static function sentence(string $field, array $conditions): string
    {
        if ($conditions === ['missing_with:' . self::recordOf($field)]) {
            return self::WITHOUT_ID;
        }

        $cases = array_map(self::condition(...), $conditions);
        $required = array_values(preg_grep('/^required /', $cases));
        $others = array_diff($cases, $required);

        foreach (['when' => ['unless', 'otherwise'], 'unless' => ['when', 'then']] as $word => [$opposite, $rest]) {
            $refusedInTheRest = preg_replace("/^required {$word} /", "refused {$opposite} ", $required);

            if ($refusedInTheRest !== $required && $refusedInTheRest === array_values($others)) {
                return "{$required[0]}, and refused {$rest}";
            }
        }

        return implode(', and ', [...$required, ...$others]);
    }

    /** What is not written as a rule of the API is a text already. */
    public static function condition(string $condition): string
    {
        if (preg_match('/^(?<rule>[a-z_]+)(?::(?<named>.+))?$/', $condition, $parts) !== 1) {
            return self::quoted($condition);
        }

        $rule = $parts['rule'];
        $names = explode(',', $parts['named'] ?? '');
        $words = self::WORDS[$rule] ?? str_replace('_', ' ', $rule);

        if ($names === ['']) {
            return $words;
        }

        if (preg_match('/_(if|unless)$/', $rule) === 1 && count($names) > 1) {
            return "{$words} `{$names[0]}` is " . self::listed(array_slice($names, 1), 'or');
        }

        return "{$words} " . self::listed($names, str_ends_with($rule, '_all') ? 'and' : 'or');
    }

    /** The names of fields and values that a text leaves plain. */
    private static function quoted(string $text): string
    {
        $parts = explode('`', $text);

        foreach ($parts as $index => $part) {
            $parts[$index] = $index % 2 === 1 ? "`{$part}`" : preg_replace('/\b[a-z]+(?:_[a-z0-9]+)+\b/', '`$0`', $part);
        }

        return implode('', $parts);
    }

    /** @param list<string> $names */
    private static function listed(array $names, string $word): string
    {
        $quoted = array_map(static fn(string $name): string => $name === 'null' ? 'null' : "`{$name}`", $names);
        $last = array_pop($quoted);

        if ($quoted === []) {
            return (string) $last;
        }

        return implode(', ', $quoted) . " {$word} {$last}";
    }
}
