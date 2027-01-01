<?php

declare(strict_types=1);

namespace Enlivy\Tools;

/** Replaces in the source of a file, and never hands back an empty one when the pattern fails. */
final class Text
{
    /** @param \Closure(array<string>): string $change */
    public static function replaced(string $pattern, \Closure $change, string $source, int $limit = -1): string
    {
        return preg_replace_callback($pattern, $change, $source, $limit)
            ?? throw new \RuntimeException('A source was not read through: ' . preg_last_error_msg() . " with {$pattern}");
    }
}
