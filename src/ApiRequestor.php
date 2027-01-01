<?php

declare(strict_types=1);

namespace Enlivy;

use Enlivy\Auth\AuthHandlerInterface;
use Enlivy\Exception\ApiConnectionException;
use Enlivy\Exception\ApiException;
use Enlivy\Exception\AuthenticationException;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\HttpClient\HttpClientInterface;
use Enlivy\Util\Headers;
use Enlivy\Util\Payload;
use Enlivy\Util\RequestOptions;
use Enlivy\Util\RetryAfter;
use Enlivy\Util\Text;

/**
 * @internal
 */
final class ApiRequestor
{
    private const array RETRYABLE_STATUS_CODES = [429, 500, 502, 503, 504];

    private const array EMPTY_STATUS_CODES = [204, 205];

    public function __construct(
        private readonly AuthHandlerInterface $authHandler,
        private readonly HttpClientInterface $httpClient,
        private readonly string $apiBase,
        private readonly int $maxRetries = 2,
        private readonly int $timeout = 30,
        private readonly string $apiVersion = Enlivy::API_VERSION,
        private readonly int $maxRetryAfter = Enlivy::DEFAULT_MAX_RETRY_AFTER,
    ) {}

    /**
     * @param bool $isRepeatable False for a GET that acts: sent again after a lost connection, it could act twice
     *
     * @throws ApiException When the answer is a failure, a redirect, or a success that is not the JSON asked for
     */
    public function request(
        string $method,
        string $path,
        #[\SensitiveParameter] ?array $params = null,
        ?RequestOptions $opts = null,
        bool $isRepeatable = true,
    ): ApiResponse {
        return $this->answerInJson($method, $this->payload($method, $path, $params), $opts, $isRepeatable);
    }

    /**
     * For the endpoints that answer a page and not JSON.
     *
     * @throws ApiException When the answer is a failure or a redirect
     */
    public function requestPage(
        string $method,
        string $path,
        #[\SensitiveParameter] ?array $params = null,
        ?RequestOptions $opts = null,
    ): ApiResponse {
        return $this->answer($method, $this->payload($method, $path, $params), $opts);
    }

    /**
     * @template T of EnlivyObject
     * @param class-string<T>|null $resourceClass The class for items in the collection
     * @return Collection<T>
     */
    public function requestCollection(
        string $method,
        string $path,
        #[\SensitiveParameter] ?array $params = null,
        ?RequestOptions $opts = null,
        ?string $resourceClass = null,
    ): Collection {
        $payload = $this->payload($method, $path, $params);
        $response = $this->answerInJson($method, $payload, $opts);

        /** @var Collection<T> $collection */
        $collection = new Collection();
        $collection->refreshFromWithClass($response->json ?? [], $resourceClass, $response);
        // The pages after this one are asked for with the same filters, and a generator is read once
        $collection->setRequestContext($this, $method, $path, $payload->params, $opts, $resourceClass);

        return $collection;
    }

    /**
     * For an operation the SDK has no method for. The path is written after the API's address, so what does not begin
     * with a slash could name another host, and `..` leads out of the path that was written.
     *
     * @throws InvalidArgumentException When the path or the method could change what is called
     * @throws ApiException When the answer is a failure, a redirect, or a success that is not the JSON asked for
     */
    public function rawRequest(
        string $method,
        string $path,
        #[\SensitiveParameter] array $params = [],
        ?RequestOptions $opts = null,
    ): ApiResponse {
        if (preg_match('/^[A-Z]+$/iD', $method) !== 1) {
            throw new InvalidArgumentException('The method is a word, such as "GET".');
        }

        if (preg_match('~^/(?!/)[^\\\\#\x00-\x20\x7F]*$~D', $path) !== 1) {
            throw new InvalidArgumentException('The path begins with one slash, such as "/organizations/org_xxx/invoices", and holds no host, "#", backslash, space or control character.');
        }

        if (preg_match('~/(?:\.|%2e){1,2}(?:/|$)~i', explode('?', $path, 2)[0]) === 1) {
            throw new InvalidArgumentException('The path holds a "." or ".." between its slashes, so the call would reach another path.');
        }

        return $this->request($method, $path, $params, $opts);
    }

    /**
     * For the endpoints that answer a file.
     *
     * @throws ApiException When the answer is a failure, a redirect, or holds no file
     */
    public function requestRaw(
        string $method,
        string $path,
        #[\SensitiveParameter] ?array $params = null,
        ?RequestOptions $opts = null,
    ): DownloadedFile {
        $response = $this->answer($method, $this->payload($method, $path, $params), $opts);

        if ($response->body === '') {
            throw ApiException::unexpectedAnswer('the file is empty', $response);
        }

        return DownloadedFile::fromAnswer($response);
    }

    private function payload(string $method, string $path, #[\SensitiveParameter] ?array $params): Payload
    {
        return Payload::of($method, $this->apiBase . $path, $params);
    }

    private function answerInJson(string $method, #[\SensitiveParameter] Payload $payload, ?RequestOptions $opts, bool $isRepeatable = true): ApiResponse
    {
        $response = $this->answer($method, $payload, $opts, $isRepeatable)->readAsJson();

        if ($response->json === null && !in_array($response->statusCode, self::EMPTY_STATUS_CODES, true)) {
            throw ApiException::unexpectedAnswer('it is not a JSON object or list', $response);
        }

        if (is_string($response->json['error']['code'] ?? null) && !isset($response->json['data'])) {
            throw ApiException::unexpectedAnswer('it is an error sent with a success status', $response);
        }

        return $response;
    }

    private function answer(string $method, #[\SensitiveParameter] Payload $payload, ?RequestOptions $opts, bool $isRepeatable = true): ApiResponse
    {
        $attempt = 0;
        $hasRefreshed = false;

        while (true) {
            try {
                return $this->sendWithFreshToken($payload, $opts, $hasRefreshed);
            } catch (ApiException $e) {
                $delay = $isRepeatable ? $this->secondsBeforeRetry($method, $e, $opts, $attempt) : null;

                if ($delay === null) {
                    throw $e;
                }

                usleep((int) ($delay * 1_000_000));
                $attempt++;
            }
        }
    }

    private function sendWithFreshToken(#[\SensitiveParameter] Payload $payload, ?RequestOptions $opts, bool &$hasRefreshed): ApiResponse
    {
        try {
            return $this->send($payload, $opts);
        } catch (AuthenticationException $e) {
            // A token the caller gave for this call is not the client's to renew
            $isCallersToken = Headers::value($opts->headers ?? [], 'Authorization') !== null;

            $mayRefresh = !$hasRefreshed && !$isCallersToken && $this->authHandler->canRefresh();

            if (!$mayRefresh || !$this->authHandler->refreshAccessToken()) {
                throw $e;
            }

            $hasRefreshed = true;
        }

        return $this->send($payload, $opts);
    }

    private function send(#[\SensitiveParameter] Payload $payload, ?RequestOptions $opts): ApiResponse
    {
        $response = $this->httpClient->send($payload->request($this->buildHeaders($opts), $opts->timeout ?? $this->timeout));

        if ($response->statusCode < 200 || $response->statusCode >= 300) {
            throw ApiException::factory($response->statusCode, $response->json, $response->headers);
        }

        return $response;
    }

    /**
     * Retries are limited to requests that are safe to replay: GETs, or
     * writes that go out with an Idempotency-Key.
     */
    private function secondsBeforeRetry(string $method, ApiException $failure, ?RequestOptions $opts, int $attempt): ?float
    {
        if ($attempt >= $this->maxRetries) {
            return null;
        }

        if (strtoupper($method) !== 'GET' && Headers::value($this->buildHeaders($opts), 'Idempotency-Key') === null) {
            return null;
        }

        if (!$failure instanceof ApiConnectionException && !in_array($failure->statusCode, self::RETRYABLE_STATUS_CODES, true)) {
            return null;
        }

        $retryAfter = RetryAfter::seconds($failure->headers) ?? (RetryAfter::isStated($failure->headers) ? PHP_INT_MAX : 0);

        if ($retryAfter > $this->maxRetryAfter) {
            return null;
        }

        $backoff = min(2.0, 0.5 * (2 ** $attempt)) * (0.5 + (mt_rand(0, 1000) / 2000));

        return max($backoff, (float) $retryAfter);
    }

    /**
     * @return array<string, string>
     */
    private function buildHeaders(?RequestOptions $opts): array
    {
        $headers = $this->authHandler->getHeaders() + Headers::common($this->apiVersion);

        if ($opts?->idempotencyKey !== null) {
            $headers['Idempotency-Key'] = $opts->idempotencyKey;
        }

        if ($opts?->locale !== null) {
            $headers['Accept-Language'] = $opts->locale;
        }

        $headers = Headers::merge($headers, $opts->headers ?? []);

        foreach ([$opts?->idempotencyKey, Headers::value($headers, 'Idempotency-Key')] as $key) {
            if ($key !== null && Text::isBlank($key)) {
                throw new InvalidArgumentException('The idempotency key is empty, so a repeat of the call would act twice. Give it a value or leave it out.');
            }
        }

        Headers::assertSendable($headers);

        return array_map(strval(...), array_filter($headers, static fn(mixed $value): bool => $value !== null));
    }
}
