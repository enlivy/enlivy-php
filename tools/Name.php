<?php

declare(strict_types=1);

namespace Enlivy\Tools;

final class Name
{
    /** @return list<string> The words of a name or a path, lowercase and singular */
    public static function words(string $name): array
    {
        $words = preg_split('/[^a-z0-9]+/', strtolower((string) preg_replace('/(?<=[a-z0-9])(?=[A-Z])/', '_', $name)), flags: PREG_SPLIT_NO_EMPTY);

        return array_map(self::singular(...), (array) $words);
    }

    public static function studly(string $name): string
    {
        return implode('', array_map(ucfirst(...), self::words($name)));
    }

    private static function singular(string $word): string
    {
        return match (true) {
            str_ends_with($word, 'ies') => substr($word, 0, -3) . 'y',
            str_ends_with($word, 'sses'), str_ends_with($word, 'xes'), str_ends_with($word, 'uses') => substr($word, 0, -2),
            str_ends_with($word, 'ss'), str_ends_with($word, 'us'), str_ends_with($word, 'is') => $word,
            default => rtrim($word, 's'),
        };
    }
}
