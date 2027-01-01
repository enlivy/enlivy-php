<?php

declare(strict_types=1);

namespace Enlivy\Util;

/**
 * @internal
 */
final class RetryAfter
{
    /** @param array<string, mixed> $headers */
    public static function isStated(array $headers): bool
    {
        return trim(Headers::value($headers, 'Retry-After') ?? '') !== '';
    }

    /**
     * The seconds the `Retry-After` header asks for, which may state a number or a date; null without a readable one.
     *
     * @param array<string, mixed> $headers
     */
    public static function seconds(array $headers): ?int
    {
        $value = trim(Headers::value($headers, 'Retry-After') ?? '');

        if (preg_match('/^\d{1,9}(?:\.\d{1,9})?$/D', $value) === 1) {
            return (int) ceil((float) $value);
        }

        $date = \DateTimeImmutable::createFromFormat('!D, d M Y H:i:s \G\M\T', $value, new \DateTimeZone('UTC'));

        if ($date === false) {
            return null;
        }

        return max(0, $date->getTimestamp() - time());
    }
}
