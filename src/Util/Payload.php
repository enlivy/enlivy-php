<?php

declare(strict_types=1);

namespace Enlivy\Util;

use Enlivy\Exception\InvalidArgumentException;
use Enlivy\HttpClient\HttpRequest;

/**
 * What a call sends, made once: a call sent again after a failure or a token refresh sends the same, and a generator is
 * read once.
 *
 * @internal
 */
final readonly class Payload
{
    private const array BODY_METHODS = ['POST', 'PUT', 'PATCH'];

    /**
     * @param array<int|string, mixed>|null $params What was read from the caller's
     * @param array<int|string, string|\CURLFile|\CURLStringFile>|null $multipart
     */
    private function __construct(
        private string $method,
        #[\SensitiveParameter] private string $url,
        #[\SensitiveParameter] public ?array $params,
        #[\SensitiveParameter] private ?string $body = null,
        #[\SensitiveParameter] private ?array $multipart = null,
    ) {}

    /**
     * @param array<int|string, mixed>|null $params
     *
     * @throws InvalidArgumentException When a value cannot be sent, or is left out of what it was to narrow
     * @throws \JsonException When JSON cannot write a value
     */
    public static function of(string $method, #[\SensitiveParameter] string $url, #[\SensitiveParameter] ?array $params): self
    {
        $method = strtoupper($method);

        if ($params === null) {
            return new self($method, $url, null);
        }

        if (!in_array($method, self::BODY_METHODS, true)) {
            $params = self::filters($method, $params);

            return new self($method, self::withQuery($url, $params), $params);
        }

        if (array_key_exists('include', $params)) {
            $params = Query::sendable(['include' => $params['include']]) + $params;
        }

        [$params, $holdsFile] = Upload::opened($params);

        // The API reads `include` from the query string alone, on every verb
        $include = is_array($params['include'] ?? null) ? implode(',', $params['include']) : $params['include'] ?? '';
        $url = $include === '' ? $url : self::withQuery($url, ['include' => $include]);
        $fields = array_diff_key($params, ['include' => true]);

        if ($holdsFile) {
            return new self($method, $url, $params, multipart: self::multipart($fields));
        }

        return new self($method, $url, $params, body: json_encode($fields, JSON_THROW_ON_ERROR));
    }

    /**
     * @param array<string, string> $headers
     */
    public function request(#[\SensitiveParameter] array $headers, int $timeout): HttpRequest
    {
        $headers = match (true) {
            $this->body !== null => Headers::merge(['Content-Type' => 'application/json'], $headers),
            $this->multipart !== null => array_filter($headers, static fn(int|string $name): bool => strcasecmp((string) $name, 'Content-Type') !== 0, ARRAY_FILTER_USE_KEY),
            default => $headers,
        };

        return new HttpRequest($this->method, $this->url, $headers, $this->body, $this->multipart, $timeout);
    }

    /**
     * A query string has no way to write an empty array or a null, so the key would go missing and the call would reach
     * more than it named. On a GET that reads as no filter, except for `ids`: none of these records is not every record.
     * A blank text is written, so a list is sent it as it was given.
     * `organization_id` is never a filter: it belongs to the path.
     *
     * @param array<int|string, mixed> $params
     * @return array<int|string, mixed>
     */
    private static function filters(string $method, #[\SensitiveParameter] array $params): array
    {
        $params = Query::sendable($params);

        foreach ($params as $key => $value) {
            $isLeftOut = match (true) {
                $key === 'include', $key === 'organization_id' => false,
                $method !== 'GET' => Query::isBlank($value),
                default => $key === 'ids' && is_array($value) && Query::isBlank($value),
            };

            if ($isLeftOut) {
                throw new InvalidArgumentException(
                    "\"{$key}\" is empty, so the call would not be limited by it. Give it a value or leave it out.",
                );
            }
        }

        return $params;
    }

    /**
     * Params for a verb that carries no body travel on the query string. DELETE is included
     * deliberately: proxies and servers are entitled to drop a DELETE body, so a filter sent
     * that way could silently vanish and widen the request it was meant to narrow.
     *
     * @param array<int|string, mixed> $params
     */
    private static function withQuery(#[\SensitiveParameter] string $url, #[\SensitiveParameter] array $params): string
    {
        if ($params === []) {
            return $url;
        }

        return $url . (str_contains($url, '?') ? '&' : '?') . http_build_query($params, '', '&');
    }

    /**
     * An upload is one flat map of fields, so what is nested is named by its path: `line_items[0][price]`.
     * The API reads an empty field as null, and no field can say that a list is empty.
     *
     * @param array<int|string, mixed> $params
     * @return array<int|string, string|\CURLFile|\CURLStringFile>
     *
     * @throws InvalidArgumentException When a value has no form a field can carry
     */
    private static function multipart(#[\SensitiveParameter] array $params, ?string $parent = null): array
    {
        $fields = [];

        foreach ($params as $key => $value) {
            $name = $parent === null ? (string) $key : "{$parent}[{$key}]";

            if ($value === []) {
                throw new InvalidArgumentException(
                    "\"{$name}\" is an empty array, which cannot be sent beside a file. Leave it out, or send it in a call without the file.",
                );
            } elseif (is_array($value)) {
                $fields += self::multipart($value, $name);
            } elseif (Upload::isFile($value)) {
                $fields[$name] = $value;
            } elseif (is_bool($value)) {
                $fields[$name] = $value ? '1' : '0';
            } elseif ($value instanceof \BackedEnum) {
                $fields[$name] = (string) $value->value;
            } elseif (self::hasText($value)) {
                $fields[$name] = (string) $value;
            } else {
                throw new InvalidArgumentException(
                    "\"{$name}\" holds a value of type " . get_debug_type($value) . ', which cannot be sent beside a file. Pass a string, a number, a boolean, an array or a file.',
                );
            }
        }

        return $fields;
    }

    /** @phpstan-assert-if-true scalar|\Stringable|null $value */
    private static function hasText(#[\SensitiveParameter] mixed $value): bool
    {
        return $value === null || is_scalar($value) || $value instanceof \Stringable;
    }
}
