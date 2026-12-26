<?php

declare(strict_types=1);

namespace Enlivy\HttpClient;

use Enlivy\ApiResponse;
use Enlivy\Enlivy;
use Enlivy\Exception\ApiConnectionException;
use Enlivy\Exception\ApiException;

final class CurlClient implements HttpClientInterface
{
    public function request(
        string $method,
        string $url,
        array $headers = [],
        ?array $params = null,
        int $timeout = 30,
    ): ApiResponse {
        [$responseBody, $responseHeaders, $statusCode] = $this->executeRequest(
            $method,
            $url,
            $headers,
            $params,
            $timeout,
        );

        return ApiResponse::fromRaw($statusCode, $responseHeaders, $responseBody);
    }

    public function requestRaw(
        string $method,
        string $url,
        array $headers = [],
        ?array $params = null,
        int $timeout = 30,
    ): string {
        [$responseBody, $responseHeaders, $statusCode] = $this->executeRequest(
            $method,
            $url,
            $headers,
            $params,
            $timeout,
        );

        if ($statusCode >= 400) {
            $json = json_decode($responseBody, true);

            throw ApiException::factory($statusCode, is_array($json) ? $json : null, $responseHeaders);
        }

        return $responseBody;
    }

    /**
     * @return array{string, array<string, string>, int}
     */
    private function executeRequest(
        string $method,
        string $url,
        array $headers,
        ?array $params,
        int $timeout,
    ): array {
        $ch = curl_init();

        $method = strtoupper($method);

        $curlHeaders = ['Accept: application/json'];
        foreach ($headers as $key => $value) {
            $curlHeaders[] = "{$key}: {$value}";
        }

        if (in_array($method, ['POST', 'PUT', 'PATCH'], true) && $params !== null) {
            [$url, $params] = self::moveIncludeToQuery($method, $url, $params);

            if ($this->hasFileUpload($params)) {
                // Multipart form data — cURL sets Content-Type automatically with boundary
                curl_setopt($ch, CURLOPT_POSTFIELDS, $this->buildMultipartFields($params));
            } else {
                $body = json_encode($params, JSON_THROW_ON_ERROR);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
                $curlHeaders[] = 'Content-Type: application/json';
            }
        } else {
            $url = self::appendQuery($method, $url, $params);
        }

        $curlOpts = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $curlHeaders,
            CURLOPT_TIMEOUT => $timeout,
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
        $body = substr((string) $response, $headerSize);

        $parsedHeaders = $this->parseHeaders($rawHeaders);

        return [$body, $parsedHeaders, $statusCode];
    }

    /**
     * Params for a verb that carries no body travel on the query string. DELETE is included
     * deliberately: proxies and servers are entitled to drop a DELETE body, so a filter sent
     * that way could silently vanish and widen the request it was meant to narrow.
     */
    private static function appendQuery(string $method, string $url, ?array $params): string
    {
        if ($params === null || $params === []) {
            return $url;
        }

        return $url . (str_contains($url, '?') ? '&' : '?') . http_build_query($params);
    }

    /**
     * The API reads `include` from the query string alone, on every verb.
     *
     * @return array{string, array<string, mixed>}
     */
    private static function moveIncludeToQuery(string $method, string $url, array $params): array
    {
        if (!array_key_exists('include', $params)) {
            return [$url, $params];
        }

        $include = $params['include'];
        unset($params['include']);

        if (is_array($include)) {
            $include = implode(',', $include);
        }

        if ($include === null || $include === '') {
            return [$url, $params];
        }

        return [self::appendQuery($method, $url, ['include' => $include]), $params];
    }

    private function hasFileUpload(array $params): bool
    {
        foreach ($params as $value) {
            if ($value instanceof \CURLFile) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build a flat array suitable for cURL multipart POST.
     * Non-file values are cast to string. Null values are omitted.
     *
     * @return array<string, string|\CURLFile>
     */
    private function buildMultipartFields(array $params): array
    {
        $fields = [];

        foreach ($params as $key => $value) {
            if ($value === null) {
                continue;
            }

            if ($value instanceof \CURLFile) {
                $fields[$key] = $value;
            } elseif (is_array($value)) {
                foreach ($value as $i => $item) {
                    $fields[$key . '[' . $i . ']'] = is_bool($item) ? ($item ? '1' : '0') : (string) $item;
                }
            } elseif (is_bool($value)) {
                $fields[$key] = $value ? '1' : '0';
            } else {
                $fields[$key] = (string) $value;
            }
        }

        return $fields;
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
