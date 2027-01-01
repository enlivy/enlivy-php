<?php

declare(strict_types=1);

namespace Enlivy\HttpClient;

use Enlivy\ApiResponse;
use Enlivy\Exception\ApiConnectionException;

/**
 * Carries one request to the API and brings its answer back. The SDK decides what is sent, reads failures and redirects
 * from the answer, and sends a call again, so a client does none of it. What a request may need to say later is added
 * to `HttpRequest`, and this method stays as it is.
 */
interface HttpClientInterface
{
    /**
     * Sends the request once and answers whatever came back, a redirect or an error status included: it follows no
     * redirect and throws none of the API's other exceptions. `ApiResponse::fromRaw()` makes the answer.
     *
     * @throws ApiConnectionException When there is no answer, or only a part of one, and nothing else
     */
    public function send(#[\SensitiveParameter] HttpRequest $request): ApiResponse;
}
