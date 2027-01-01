<?php

declare(strict_types=1);

namespace Enlivy;

use Enlivy\Auth\ApiKeyAuth;
use Enlivy\Auth\AuthHandlerInterface;
use Enlivy\Auth\OAuthAuth;
use Enlivy\Exception\ApiException;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\HttpClient\CurlClient;
use Enlivy\HttpClient\HttpClientInterface;
use Enlivy\Service\CoreServiceFactory;
use Enlivy\Util\RequestOptions;
use Enlivy\Util\Settings;

class BaseEnlivyClient implements EnlivyClientInterface
{
    private const array PERSON_CREDENTIALS = ['api_key' => true, 'access_token' => true, 'refresh_token' => true];

    private readonly string $apiBase;
    private readonly ?string $organizationId;
    private readonly ApiRequestor $requestor;
    private readonly CoreServiceFactory $serviceFactory;

    /**
     * A setting the config leaves out falls back to Enlivy::get*(). Credentials fall back in two groups: a person's
     * (`api_key`, `access_token`, `refresh_token`) and the application's (`client_id`, `client_secret`). A config that
     * names one of a group, null included, uses its own for the whole group.
     *
     * @param array{
     *     api_key?: string|null,
     *     access_token?: string|null,
     *     refresh_token?: string|null,
     *     client_id?: string|null,
     *     client_secret?: string|null,
     *     organization_id?: string,
     *     api_base?: string,
     *     http_client?: HttpClientInterface,
     *     max_retries?: int,
     *     timeout?: int,
     *     on_token_refresh?: callable,
     *     api_version?: string,
     *     max_retry_after?: int,
     * } $config
     *
     * @throws InvalidArgumentException When a setting is unknown or malformed, or there is nothing to sign in with
     */
    public function __construct(#[\SensitiveParameter] array $config = [])
    {
        Settings::assertKnown($config, Settings::CLIENT);

        $isOneNamedEmpty = array_filter(array_intersect_key($config, self::PERSON_CREDENTIALS), static fn(mixed $credential): bool => empty($credential)) !== [];
        $isOneSetGlobally = Enlivy::getApiKey() || Enlivy::getAccessToken() || Enlivy::getRefreshToken();
        $config = $this->mergeWithGlobalConfig($config);

        $this->apiBase = rtrim($config['api_base'] ?? Enlivy::DEFAULT_API_BASE, '/');
        $this->organizationId = $config['organization_id'] ?? null;

        Enlivy::assertApiBase($this->apiBase);
        Enlivy::assertApiVersion($config['api_version']);

        $httpClient = $config['http_client'] ?? new CurlClient();
        $authHandler = $this->resolveAuthHandler($config, $httpClient, $isOneNamedEmpty && $isOneSetGlobally);

        $this->requestor = new ApiRequestor(
            authHandler: $authHandler,
            httpClient: $httpClient,
            apiBase: $this->apiBase,
            maxRetries: $config['max_retries'] ?? Enlivy::getMaxNetworkRetries(),
            timeout: $config['timeout'] ?? Enlivy::getTimeout(),
            apiVersion: $config['api_version'],
            maxRetryAfter: $config['max_retry_after'],
        );

        $this->serviceFactory = new CoreServiceFactory($this);
    }

    public function __get(string $name): mixed
    {
        return $this->serviceFactory->getService($name);
    }

    /**
     * Calls an operation, or gives one a parameter, that the SDK does not cover yet. Credentials, version, retries and
     * exceptions are those of every call. The path is the whole one after the API's address, the organization included, so
     * `RequestOptions(organizationId:)` has no effect on it. It answers JSON alone: a file or a page throws `ApiException`.
     *
     * @param array<int|string, mixed> $params
     *
     * @throws InvalidArgumentException When the path could reach another host, or another path than the one written
     * @throws ApiException When the answer is a failure, a redirect, or not JSON
     */
    public function rawRequest(string $method, string $path, #[\SensitiveParameter] array $params = [], ?RequestOptions $opts = null): ApiResponse
    {
        return $this->requestor->rawRequest($method, $path, $params, $opts);
    }

    /**
     * @internal
     */
    public function getRequestor(): ApiRequestor
    {
        return $this->requestor;
    }

    public function getOrganizationId(): ?string
    {
        return $this->organizationId;
    }

    public function getApiBase(): string
    {
        return $this->apiBase;
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private function mergeWithGlobalConfig(#[\SensitiveParameter] array $config): array
    {
        $settings = [
            'organization_id' => $config['organization_id'] ?? Enlivy::getOrganizationId(),
            'api_base' => $config['api_base'] ?? Enlivy::getApiBase(),
            'max_retries' => $config['max_retries'] ?? Enlivy::getMaxNetworkRetries(),
            'timeout' => $config['timeout'] ?? Enlivy::getTimeout(),
            'api_version' => $config['api_version'] ?? Enlivy::getApiVersion(),
            'max_retry_after' => $config['max_retry_after'] ?? Enlivy::getMaxRetryAfter(),
            'on_token_refresh' => $config['on_token_refresh'] ?? Enlivy::getOnTokenRefresh(),
            'http_client' => $config['http_client'] ?? null,
        ];

        $isPersonNamed = array_intersect_key($config, self::PERSON_CREDENTIALS) !== [];
        $isApplicationNamed = array_intersect_key($config, ['client_id' => true, 'client_secret' => true]) !== [];

        return $settings + [
            'api_key' => $isPersonNamed ? ($config['api_key'] ?? null) : Enlivy::getApiKey(),
            'access_token' => $isPersonNamed ? ($config['access_token'] ?? null) : Enlivy::getAccessToken(),
            'refresh_token' => $isPersonNamed ? ($config['refresh_token'] ?? null) : Enlivy::getRefreshToken(),
            'client_id' => $isApplicationNamed ? ($config['client_id'] ?? null) : Enlivy::getClientId(),
            'client_secret' => $isApplicationNamed ? ($config['client_secret'] ?? null) : Enlivy::getClientSecret(),
        ];
    }

    private function resolveAuthHandler(#[\SensitiveParameter] array $config, HttpClientInterface $httpClient, bool $isGlobalOneSetAside): AuthHandlerInterface
    {
        if (!empty($config['api_key'])) {
            return new ApiKeyAuth($config['api_key']);
        }

        if (!empty($config['access_token'])) {
            return new OAuthAuth(
                accessToken: $config['access_token'],
                refreshToken: $config['refresh_token'] ?? null,
                clientId: $config['client_id'] ?? null,
                clientSecret: $config['client_secret'] ?? null,
                tokenEndpoint: $this->apiBase . '/oauth/token',
                httpClient: $httpClient,
                onTokenRefresh: $config['on_token_refresh'],
                apiVersion: $config['api_version'],
            );
        }

        throw new InvalidArgumentException(
            'You must provide either "api_key" or "access_token" in the client configuration or via Enlivy::setApiKey()/Enlivy::setAccessToken().'
            . ($isGlobalOneSetAside ? ' A credential named in the configuration counts as given, also as null: leave the key out to use the one set globally.' : ''),
        );
    }
}
