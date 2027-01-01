<?php

declare(strict_types=1);

namespace Enlivy\HttpClient;

use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Util\Headers;

/**
 * One request, finished: a client sends it as it is. To change one use `withHeader()`, and never build a new one from its
 * parts, or what a later release adds is lost. The headers, the URL and the body hold a caller's credentials and data, so
 * leave them out of a log.
 */
final readonly class HttpRequest
{
    /**
     * @param string $url The whole address, its query included
     * @param array<string, string> $headers The `Content-Type` included. An upload states none: only what writes its
     *     parts knows the boundary
     * @param string|null $body The body as text, or null for none
     * @param array<int|string, string|\CURLFile|\CURLStringFile>|null $multipart The fields of an upload in place of a
     *     body, each under its full name, such as `line_items[0][price]`. A file on the disk is still to be read
     * @param int $timeout The seconds the whole call may take, connecting included; 0 for no limit, though `CurlClient`
     *     still stops after 10 seconds without a connection
     *
     * @throws InvalidArgumentException When it is given a body and the fields of an upload
     */
    public function __construct(
        public string $method,
        #[\SensitiveParameter] public string $url,
        #[\SensitiveParameter] public array $headers = [],
        #[\SensitiveParameter] public ?string $body = null,
        #[\SensitiveParameter] public ?array $multipart = null,
        public int $timeout = 30,
    ) {
        if ($body !== null && $multipart !== null) {
            throw new InvalidArgumentException('A request holds a body or the fields of an upload, never both.');
        }
    }

    /**
     * The same request with one header set. It takes the place of a header of that name in any letter case.
     *
     * @throws InvalidArgumentException When the name or the value would start another header line
     */
    public function withHeader(string $name, #[\SensitiveParameter] string $value): self
    {
        Headers::assertSendable([$name => $value]);

        return new self(...['headers' => Headers::merge($this->headers, [$name => $value])] + get_object_vars($this));
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'headers' => array_map(static fn(): string => '(set)', $this->headers),
            'body' => $this->body === null ? null : '(set)',
            'multipart' => $this->multipart === null ? null : '(set)',
        ] + get_object_vars($this);
    }
}
