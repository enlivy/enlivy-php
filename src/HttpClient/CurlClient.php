<?php

declare(strict_types=1);

namespace Enlivy\HttpClient;

use Enlivy\ApiResponse;
use Enlivy\Enlivy;
use Enlivy\Exception\ApiConnectionException;

final class CurlClient implements HttpClientInterface
{
    public function send(#[\SensitiveParameter] HttpRequest $request): ApiResponse
    {
        $ch = curl_init();

        $body = $request->multipart ?? $request->body;

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $curlHeaders = [];
        foreach ($request->headers as $name => $value) {
            $curlHeaders[] = "{$name}: {$value}";
        }

        $curlOpts = [
            CURLOPT_URL => $request->url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $request->method,
            CURLOPT_HTTPHEADER => $curlHeaders,
            CURLOPT_TIMEOUT => $request->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HEADER => true,
        ];

        if (!Enlivy::getVerifySslCerts()) {
            $curlOpts[CURLOPT_SSL_VERIFYPEER] = false;
            $curlOpts[CURLOPT_SSL_VERIFYHOST] = 0;
        }

        if (Enlivy::getCaBundlePath() !== null) {
            $curlOpts[CURLOPT_CAINFO] = Enlivy::getCaBundlePath();
        }

        curl_setopt_array($ch, $curlOpts);

        $response = curl_exec($ch);

        if ($response === false) {
            $error = curl_error($ch);
            $errno = curl_errno($ch);

            throw new ApiConnectionException(
                "Could not connect to Enlivy API: {$error} (errno {$errno})",
            );
        }

        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);

        $rawHeaders = substr((string) $response, 0, $headerSize);
        $responseBody = substr((string) $response, $headerSize);

        return ApiResponse::fromRaw($statusCode, $this->parseHeaders($rawHeaders), $responseBody);
    }

    /**
     * @return array<string, string>
     */
    private function parseHeaders(string $rawHeaders): array
    {
        $headers = [];

        foreach (explode("\r\n", $rawHeaders) as $line) {
            if (str_contains($line, ':')) {
                [$key, $value] = explode(':', $line, 2);
                $headers[trim($key)] = trim($value);
            }
        }

        return $headers;
    }
}
