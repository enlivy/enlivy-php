<?php

declare(strict_types=1);

namespace Enlivy;

use Enlivy\Util\Headers;

final readonly class ApiResponse
{
    /**
     * @param array<string, string|list<string>> $headers
     */
    public function __construct(
        public int $statusCode,
        public array $headers,
        public string $body,
        public ?array $json = null,
    ) {}

    /**
     * The answer to a request, from what came back; `$body` is the text as received. A file, which a success names in
     * `Content-Disposition`, is never read as JSON: that takes many times its size in memory.
     *
     * @param array<string, string|list<string>> $headers
     */
    public static function fromRaw(int $statusCode, array $headers, string $body): self
    {
        $isFile = $statusCode >= 200 && $statusCode < 300 && Headers::value($headers, 'Content-Disposition') !== null;
        $response = new self($statusCode, $headers, $body);

        if ($isFile) {
            return $response;
        }

        return $response->readAsJson();
    }

    /**
     * For a call that asks for JSON: a proxy may name any answer in `Content-Disposition`, a record too.
     *
     * @internal
     */
    public function readAsJson(): self
    {
        $json = $this->json ?? json_decode($this->body, true);

        return new self($this->statusCode, $this->headers, $this->body, is_array($json) ? $json : null);
    }

    public function getHeader(string $name): ?string
    {
        $lower = strtolower($name);

        foreach ($this->headers as $key => $value) {
            if (strtolower((string) $key) !== $lower) {
                continue;
            }

            if (is_array($value)) {
                return $value[0] ?? null;
            }

            return (string) $value;
        }

        return null;
    }
}
