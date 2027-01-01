<?php

declare(strict_types=1);

namespace Enlivy;

use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Util\Settings;

/**
 * Global configuration singleton for Enlivy SDK.
 *
 * Provides static access to API configuration, similar to Stripe\Stripe::setApiKey().
 *
 * Usage:
 *   Enlivy\Enlivy::setApiKey('1|your_token');
 *   Enlivy\Enlivy::setOrganizationId('org_xxx');
 *   $client = new Enlivy\EnlivyClient();
 */
final class Enlivy
{
    public const string VERSION = '6.0.0';

    /** The version of the API this release was written for, stated on every request. */
    public const string API_VERSION = '2026-12-30';

    public const string DEFAULT_API_BASE = 'https://api.enlivy.com';

    public const int DEFAULT_MAX_RETRY_AFTER = 30;

    private static ?string $apiKey = null;

    private static ?string $clientId = null;

    private static ?string $clientSecret = null;

    private static ?string $accessToken = null;

    private static ?string $refreshToken = null;

    private static ?string $organizationId = null;

    private static string $apiBase = self::DEFAULT_API_BASE;

    private static bool $verifySslCerts = true;

    private static ?string $caBundlePath = null;

    private static int $maxNetworkRetries = 2;

    private static bool $enableTelemetry = true;

    private static int $timeout = 30;

    private static string $apiVersion = self::API_VERSION;

    private static int $maxRetryAfter = self::DEFAULT_MAX_RETRY_AFTER;

    private static ?string $portalToken = null;

    /**
     * Callback for token refresh events.
     *
     * @var callable|null
     */
    private static $onTokenRefresh = null;

    public static function getApiKey(): ?string
    {
        return self::$apiKey;
    }

    public static function setApiKey(#[\SensitiveParameter] ?string $apiKey): void
    {
        self::$apiKey = $apiKey;
    }

    public static function getClientId(): ?string
    {
        return self::$clientId;
    }

    public static function setClientId(?string $clientId): void
    {
        self::$clientId = $clientId;
    }

    public static function getClientSecret(): ?string
    {
        return self::$clientSecret;
    }

    public static function setClientSecret(#[\SensitiveParameter] ?string $clientSecret): void
    {
        self::$clientSecret = $clientSecret;
    }

    public static function getAccessToken(): ?string
    {
        return self::$accessToken;
    }

    public static function setAccessToken(#[\SensitiveParameter] ?string $accessToken): void
    {
        self::$accessToken = $accessToken;
    }

    public static function getRefreshToken(): ?string
    {
        return self::$refreshToken;
    }

    public static function setRefreshToken(#[\SensitiveParameter] ?string $refreshToken): void
    {
        self::$refreshToken = $refreshToken;
    }

    public static function getOrganizationId(): ?string
    {
        return self::$organizationId;
    }

    public static function setOrganizationId(?string $organizationId): void
    {
        self::$organizationId = $organizationId;
    }

    public static function getPortalToken(): ?string
    {
        return self::$portalToken;
    }

    public static function setPortalToken(#[\SensitiveParameter] ?string $portalToken): void
    {
        self::$portalToken = $portalToken;
    }

    public static function getApiBase(): string
    {
        return self::$apiBase;
    }

    /**
     * @throws InvalidArgumentException When it is not an http or https URL, or carries a query or a fragment
     */
    public static function setApiBase(#[\SensitiveParameter] string $apiBase): void
    {
        self::assertApiBase($apiBase);
        self::$apiBase = $apiBase;
    }

    /**
     * @internal
     */
    public static function assertApiBase(#[\SensitiveParameter] string $apiBase): void
    {
        if (preg_match('~^https?://[^/\\\\?#\x00-\x20\x7F]+(?:/[^?#\x00-\x20\x7F]*)?$~iD', $apiBase) !== 1) {
            throw new InvalidArgumentException('The API base is an http or https URL with no query and no fragment, such as "' . self::DEFAULT_API_BASE . '".');
        }
    }

    public static function getVerifySslCerts(): bool
    {
        return self::$verifySslCerts;
    }

    public static function setVerifySslCerts(bool $verify): void
    {
        self::$verifySslCerts = $verify;
    }

    public static function getCaBundlePath(): ?string
    {
        return self::$caBundlePath;
    }

    public static function setCaBundlePath(?string $path): void
    {
        self::$caBundlePath = $path;
    }

    public static function getMaxNetworkRetries(): int
    {
        return self::$maxNetworkRetries;
    }

    public static function setMaxNetworkRetries(int $maxRetries): void
    {
        self::$maxNetworkRetries = $maxRetries;
    }

    /**
     * Whether the SDK sends the anonymous client-runtime telemetry header
     * (SDK version, PHP version, OS family).
     */
    public static function getEnableTelemetry(): bool
    {
        return self::$enableTelemetry;
    }

    public static function setEnableTelemetry(bool $enable): void
    {
        self::$enableTelemetry = $enable;
    }

    public static function getTimeout(): int
    {
        return self::$timeout;
    }

    public static function setTimeout(int $timeout): void
    {
        self::$timeout = $timeout;
    }

    public static function getApiVersion(): string
    {
        return self::$apiVersion;
    }

    /**
     * The API version every request states, unless a client or a call names another.
     *
     * @throws InvalidArgumentException When it is not written as a date (YYYY-MM-DD)
     */
    public static function setApiVersion(string $apiVersion): void
    {
        self::assertApiVersion($apiVersion);
        self::$apiVersion = $apiVersion;
    }

    /**
     * @internal
     */
    public static function assertApiVersion(string $apiVersion): void
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $apiVersion) !== 1) {
            throw new InvalidArgumentException('An API version is written as a date, such as "' . self::API_VERSION . '".');
        }
    }

    public static function getMaxRetryAfter(): int
    {
        return self::$maxRetryAfter;
    }

    /**
     * The longest wait, in seconds, the API may ask for before a retry. Asked for longer, the call fails at once.
     */
    public static function setMaxRetryAfter(int $seconds): void
    {
        self::$maxRetryAfter = $seconds;
    }

    /**
     * @return callable|null
     */
    public static function getOnTokenRefresh(): ?callable
    {
        return self::$onTokenRefresh;
    }

    /**
     * Called when OAuth tokens are refreshed.
     * Signature: fn(string $accessToken, string $refreshToken): void
     */
    public static function setOnTokenRefresh(?callable $callback): void
    {
        self::$onTokenRefresh = $callback;
    }

    /**
     * Configure multiple settings at once.
     *
     * @param array{
     *     api_key?: string|null,
     *     client_id?: string|null,
     *     client_secret?: string|null,
     *     access_token?: string|null,
     *     refresh_token?: string|null,
     *     portal_token?: string|null,
     *     organization_id?: string|null,
     *     api_base?: string,
     *     verify_ssl_certs?: bool,
     *     ca_bundle_path?: string|null,
     *     max_network_retries?: int,
     *     timeout?: int,
     *     api_version?: string,
     *     max_retry_after?: int,
     *     on_token_refresh?: callable|null,
     * } $config
     */
    public static function configure(#[\SensitiveParameter] array $config): void
    {
        Settings::assertKnown($config, Settings::GLOBAL);

        if (isset($config['api_key'])) {
            self::setApiKey($config['api_key']);
        }
        if (isset($config['client_id'])) {
            self::setClientId($config['client_id']);
        }
        if (isset($config['client_secret'])) {
            self::setClientSecret($config['client_secret']);
        }
        if (isset($config['access_token'])) {
            self::setAccessToken($config['access_token']);
        }
        if (isset($config['refresh_token'])) {
            self::setRefreshToken($config['refresh_token']);
        }
        if (isset($config['portal_token'])) {
            self::setPortalToken($config['portal_token']);
        }
        if (isset($config['organization_id'])) {
            self::setOrganizationId($config['organization_id']);
        }
        if (isset($config['api_base'])) {
            self::setApiBase($config['api_base']);
        }
        if (isset($config['verify_ssl_certs'])) {
            self::setVerifySslCerts($config['verify_ssl_certs']);
        }
        if (isset($config['ca_bundle_path'])) {
            self::setCaBundlePath($config['ca_bundle_path']);
        }
        if (isset($config['max_network_retries'])) {
            self::setMaxNetworkRetries($config['max_network_retries']);
        }
        if (isset($config['timeout'])) {
            self::setTimeout($config['timeout']);
        }
        if (isset($config['api_version'])) {
            self::setApiVersion($config['api_version']);
        }
        if (isset($config['max_retry_after'])) {
            self::setMaxRetryAfter($config['max_retry_after']);
        }
        if (array_key_exists('on_token_refresh', $config)) {
            self::setOnTokenRefresh($config['on_token_refresh']);
        }
    }

    /**
     * Reset all configuration to defaults.
     *
     * Useful for testing.
     */
    public static function reset(): void
    {
        self::$apiKey = null;
        self::$clientId = null;
        self::$clientSecret = null;
        self::$accessToken = null;
        self::$refreshToken = null;
        self::$portalToken = null;
        self::$organizationId = null;
        self::$apiBase = self::DEFAULT_API_BASE;
        self::$verifySslCerts = true;
        self::$caBundlePath = null;
        self::$maxNetworkRetries = 2;
        self::$enableTelemetry = true;
        self::$timeout = 30;
        self::$apiVersion = self::API_VERSION;
        self::$maxRetryAfter = self::DEFAULT_MAX_RETRY_AFTER;
        self::$onTokenRefresh = null;
    }

    /**
     * The settings in force. A credential reads `(set)` or null, never its value.
     *
     * @return array<string, mixed>
     */
    public static function toArray(): array
    {
        return [
            'api_key' => self::masked(self::$apiKey),
            'client_id' => self::$clientId,
            'client_secret' => self::masked(self::$clientSecret),
            'access_token' => self::masked(self::$accessToken),
            'refresh_token' => self::masked(self::$refreshToken),
            'portal_token' => self::masked(self::$portalToken),
            'organization_id' => self::$organizationId,
            'api_base' => self::$apiBase,
            'verify_ssl_certs' => self::$verifySslCerts,
            'ca_bundle_path' => self::$caBundlePath,
            'max_network_retries' => self::$maxNetworkRetries,
            'timeout' => self::$timeout,
            'api_version' => self::$apiVersion,
            'max_retry_after' => self::$maxRetryAfter,
        ];
    }

    private static function masked(#[\SensitiveParameter] ?string $secret): ?string
    {
        return $secret === null ? null : '(set)';
    }
}
