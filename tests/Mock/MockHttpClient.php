<?php

declare(strict_types=1);

namespace Enlivy\Tests\Mock;

use Enlivy\ApiResponse;
use Enlivy\HttpClient\HttpClientInterface;
use Enlivy\HttpClient\HttpRequest;

final class MockHttpClient implements HttpClientInterface
{
    /** @var list<array{method: string, url: string, headers: array, params: array, request: HttpRequest}> `params` holds the query and the body, as the API reads them */
    private array $requests = [];

    /** @var list<ApiResponse> */
    private array $responses = [];

    private int $responseIndex = 0;

    public function addResponse(int $statusCode, array $json, array $headers = []): self
    {
        $this->responses[] = new ApiResponse(
            statusCode: $statusCode,
            headers: $headers,
            body: json_encode($json, JSON_THROW_ON_ERROR),
            json: $json,
        );

        return $this;
    }

    public function addRawResponse(int $statusCode, string $body, array $headers = []): self
    {
        $this->responses[] = ApiResponse::fromRaw($statusCode, $headers, $body);

        return $this;
    }

    public function send(HttpRequest $request): ApiResponse
    {
        [$url, $query] = explode('?', $request->url, 2) + [1 => ''];
        parse_str($query, $filters);

        $this->requests[] = [
            'method' => $request->method,
            'url' => $url,
            'headers' => $request->headers,
            'params' => $filters + ($request->multipart ?? json_decode($request->body ?? '[]', true, flags: JSON_THROW_ON_ERROR)),
            'request' => $request,
        ];

        return $this->responses[$this->responseIndex++] ?? ApiResponse::fromRaw(200, [], '{"data":[]}');
    }

    /**
     * @return list<array{method: string, url: string, headers: array, params: array, request: HttpRequest}>
     */
    public function getRequests(): array
    {
        return $this->requests;
    }

    public function getLastRequest(): ?array
    {
        return $this->requests[count($this->requests) - 1] ?? null;
    }

    public function getRequestCount(): int
    {
        return count($this->requests);
    }

    public function reset(): void
    {
        $this->requests = [];
        $this->responses = [];
        $this->responseIndex = 0;
    }
}
