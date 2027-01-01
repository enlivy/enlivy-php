<?php

declare(strict_types=1);

namespace Enlivy\Util;

use Enlivy\Exception\InvalidArgumentException;

/**
 * @internal
 */
final class Settings
{
    public const string CLIENT = 'EnlivyClient';
    public const string PORTAL_CLIENT = 'EnlivyPortalClient';
    public const string GLOBAL = 'Enlivy::configure()';

    private const array TAKEN_BY = [
        self::CLIENT => [
            'api_key', 'access_token', 'refresh_token', 'client_id', 'client_secret', 'organization_id', 'api_base', 'http_client',
            'max_retries', 'timeout', 'on_token_refresh', 'api_version', 'max_retry_after',
        ],
        self::PORTAL_CLIENT => [
            'portal_token', 'organization_id', 'api_base', 'http_client', 'max_retries', 'timeout', 'api_version', 'max_retry_after',
        ],
        self::GLOBAL => [
            'api_key', 'client_id', 'client_secret', 'access_token', 'refresh_token', 'portal_token', 'organization_id', 'api_base',
            'verify_ssl_certs', 'ca_bundle_path', 'max_network_retries', 'timeout', 'api_version', 'max_retry_after', 'on_token_refresh',
        ],
    ];

    /**
     * A setting nobody reads leaves the default in force without a word, a credential's too.
     *
     * @param array<int|string, mixed> $config
     * @param self::CLIENT|self::PORTAL_CLIENT|self::GLOBAL $taker
     *
     * @throws InvalidArgumentException When a key is no setting of the taker
     */
    public static function assertKnown(#[\SensitiveParameter] array $config, string $taker): void
    {
        $known = self::TAKEN_BY[$taker];

        foreach (array_diff(array_map(strval(...), array_keys($config)), $known) as $unknown) {
            throw new InvalidArgumentException(
                "Unknown setting: \"{$unknown}\"." . self::hint($unknown, $known) . ' The settings are: ' . implode(', ', $known) . '.',
            );
        }
    }

    /** @param list<string> $known */
    private static function hint(string $unknown, array $known): string
    {
        foreach (self::TAKEN_BY as $other => $settings) {
            if (in_array($unknown, $settings, true)) {
                return " It is a setting of {$other}.";
            }
        }

        foreach ([1, 2] as $distance) {
            foreach ($known as $name) {
                if (levenshtein(strtolower($unknown), $name) === $distance) {
                    return " The nearest one is \"{$name}\".";
                }
            }
        }

        return '';
    }
}
