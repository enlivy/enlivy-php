<?php

declare(strict_types=1);

namespace Enlivy\Tests\Mock;

use Enlivy\ApiResponse;
use Enlivy\Exception\ApiConnectionException;
use Enlivy\HttpClient\HttpClientInterface;
use Enlivy\HttpClient\HttpRequest;

final class UnreachableHttpClient implements HttpClientInterface
{
    public int $requestCount = 0;

    public function send(HttpRequest $request): ApiResponse
    {
        $this->requestCount++;

        throw new ApiConnectionException('The connection was lost.');
    }
}
