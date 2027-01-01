<?php

declare(strict_types=1);

namespace Enlivy\Auth;

use Enlivy\Enlivy;
use Enlivy\Exception\ApiException;
use Enlivy\HttpClient\CurlClient;
use Enlivy\HttpClient\HttpClientInterface;
use Enlivy\Util\Headers;
use Enlivy\Util\Payload;
use Enlivy\Util\Secret;

/**
 * @internal
 */
final class OAuthAuth implements AuthHandlerInterface
{
    private Secret $accessToken;
    private ?Secret $refreshToken;
    private readonly ?string $clientId;
    private readonly ?Secret $clientSecret;
    private readonly string $tokenEndpoint;
    private readonly HttpClientInterface $httpClient;
    private ?\Closure $onTokenRefresh;
    private readonly string $apiVersion;

    /**
     * @param (callable(string, string): mixed)|null $onTokenRefresh
     */
    public function __construct(
        #[\SensitiveParameter] string $accessToken,
        #[\SensitiveParameter] ?string $refreshToken = null,
        ?string $clientId = null,
        #[\SensitiveParameter] ?string $clientSecret = null,
        string $tokenEndpoint = '',
        HttpClientInterface $httpClient = new CurlClient(),
        ?callable $onTokenRefresh = null,
        string $apiVersion = Enlivy::API_VERSION,
    ) {
        $this->accessToken = new Secret($accessToken);
        $this->refreshToken = $refreshToken === null ? null : new Secret($refreshToken);
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret === null ? null : new Secret($clientSecret);
        $this->tokenEndpoint = $tokenEndpoint;
        $this->httpClient = $httpClient;
        $this->onTokenRefresh = $onTokenRefresh === null ? null : $onTokenRefresh(...);
        $this->apiVersion = $apiVersion;
    }

    public function getHeaders(): array
    {
        return [
            'Authorization' => "Bearer {$this->accessToken->reveal()}",
        ];
    }

    public function canRefresh(): bool
    {
        return $this->refreshToken !== null
            && $this->clientId !== null
            && $this->clientSecret !== null
            && $this->tokenEndpoint !== '';
    }

    /**
     * @throws ApiException When the token endpoint cannot answer for now
     */
    public function refreshAccessToken(): bool
    {
        if (!$this->canRefresh()) {
            return false;
        }

        $payload = Payload::of('POST', $this->tokenEndpoint, [
            'grant_type' => 'refresh_token',
            'refresh_token' => $this->refreshToken->reveal(),
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret->reveal(),
        ]);

        $response = $this->httpClient->send($payload->request(Headers::common($this->apiVersion), 30))->readAsJson();

        // The refresh token is still good, so this is no refusal of the credentials
        if ($response->statusCode === 429 || $response->statusCode >= 500) {
            throw ApiException::factory($response->statusCode, $response->json, $response->headers, 'The token refresh failed: ');
        }

        $accessToken = $response->json['access_token'] ?? null;

        $holdsToken = is_string($accessToken) && $accessToken !== '';

        if ($response->statusCode !== 200 || !$holdsToken) {
            return false;
        }

        $this->accessToken = new Secret($accessToken);

        $refreshToken = $response->json['refresh_token'] ?? null;

        if (is_string($refreshToken) && $refreshToken !== '') {
            $this->refreshToken = new Secret($refreshToken);
        }

        if ($this->onTokenRefresh !== null) {
            ($this->onTokenRefresh)($accessToken, $this->refreshToken->reveal());
        }

        return true;
    }

    public function getAccessToken(): string
    {
        return $this->accessToken->reveal();
    }

    public function getRefreshToken(): ?string
    {
        return $this->refreshToken?->reveal();
    }

    public function onTokenRefresh(callable $callback): void
    {
        $this->onTokenRefresh = $callback(...);
    }

    public function __serialize(): array
    {
        return [];
    }

    public function __unserialize(#[\SensitiveParameter] array $data): void
    {
        $this->accessToken = new Secret(null);
        $this->refreshToken = null;
        $this->clientId = null;
        $this->clientSecret = null;
        $this->tokenEndpoint = '';
        $this->httpClient = new CurlClient();
        $this->onTokenRefresh = null;
        $this->apiVersion = Enlivy::API_VERSION;
    }
}
