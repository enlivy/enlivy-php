<?php

declare(strict_types=1);

namespace Enlivy\Util;

use Enlivy\Enlivy;
use Enlivy\Exception\InvalidArgumentException;

/**
 * @internal
 */
final class Headers
{
    /**
     * What every request states, a token refresh included.
     *
     * @return array<string, string>
     */
    public static function common(string $apiVersion): array
    {
        $headers = [
            'Accept' => 'application/json',
            'User-Agent' => 'Enlivy/PhpSDK/' . Enlivy::VERSION,
            'Enlivy-Version' => $apiVersion,
        ];

        if (Enlivy::getEnableTelemetry()) {
            $headers['X-Enlivy-Client-User-Agent'] = json_encode([
                'sdk' => 'enlivy-php',
                'sdk_version' => Enlivy::VERSION,
                'lang' => 'php',
                'lang_version' => PHP_VERSION,
                'os' => PHP_OS_FAMILY,
            ], JSON_THROW_ON_ERROR);
        }

        return $headers;
    }

    /**
     * Names match in any letter case, so an override replaces the default instead of going out beside it.
     *
     * @template T
     * @param array<string, string> $headers
     * @param array<string, T> $overrides
     * @return array<string, string|T>
     */
    public static function merge(#[\SensitiveParameter] array $headers, #[\SensitiveParameter] array $overrides): array
    {
        foreach ($overrides as $name => $value) {
            foreach (array_keys($headers) as $present) {
                if (strcasecmp((string) $present, (string) $name) === 0) {
                    unset($headers[$present]);
                }
            }

            $headers[$name] = $value;
        }

        return $headers;
    }

    /**
     * @param array<string, mixed> $headers
     */
    public static function value(#[\SensitiveParameter] array $headers, string $name): ?string
    {
        foreach ($headers as $present => $value) {
            if (strcasecmp((string) $present, $name) === 0) {
                $first = is_array($value) ? $value[0] ?? '' : $value;

                return (string) $first;
            }
        }

        return null;
    }

    /**
     * The value of an answer's header, null when it is not there or is blank.
     *
     * @param array<string, mixed> $headers
     */
    public static function text(#[\SensitiveParameter] array $headers, string $name): ?string
    {
        $value = trim(self::value($headers, $name) ?? '');

        return $value === '' ? null : $value;
    }

    /**
     * @param array<string, mixed> $headers
     *
     * @throws InvalidArgumentException When a name or a value would start another header line, or a value is a list
     */
    public static function assertSendable(#[\SensitiveParameter] array $headers): void
    {
        foreach ($headers as $name => $value) {
            if (preg_match('/^[A-Za-z0-9!#$%&\'*+.^_`|~-]+$/D', (string) $name) !== 1) {
                throw new InvalidArgumentException('A header name holds a character that no header name may hold.');
            }

            if (is_array($value)) {
                throw new InvalidArgumentException("The value of the {$name} header is a list. Give it as one text.");
            }

            if (preg_match('/[\r\n\0]/', (string) $value) === 1) {
                throw new InvalidArgumentException("The value of the {$name} header holds a line break or a null byte.");
            }
        }
    }
}
