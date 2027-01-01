<?php

declare(strict_types=1);

namespace Enlivy;

use Enlivy\Util\FileName;
use Enlivy\Util\Headers;

/**
 * A file the API answered. Used as a text it is the contents, so `file_put_contents($path, $file)` writes the file.
 * It is not JsonSerializable, since a framework would then answer JSON where the file belongs.
 */
final readonly class DownloadedFile implements \Stringable
{
    /**
     * @param string|null $name The name the API gave the file, with no directory in it; null when it gave none. It may
     *     come from whoever sent the file, can have any ending and can match a file already there: save under a name of
     *     your own
     * @param string|null $contentType Such as `application/pdf`; null when the API stated none
     * @param string|null $requestReference What to quote to support about this download
     */
    public function __construct(
        public string $contents,
        public ?string $name = null,
        public ?string $contentType = null,
        public ?string $requestReference = null,
    ) {}

    /**
     * @internal
     */
    public static function fromAnswer(ApiResponse $response): self
    {
        return new self(
            $response->body,
            FileName::fromDisposition(Headers::text($response->headers, 'Content-Disposition') ?? ''),
            Headers::text($response->headers, 'Content-Type'),
            Headers::text($response->headers, 'X-Request-Id'),
        );
    }

    public function __toString(): string
    {
        return $this->contents;
    }
}
