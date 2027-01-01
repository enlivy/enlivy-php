<?php

declare(strict_types=1);

namespace Enlivy\Util;

final readonly class RequestOptions
{
    /**
     * @param array<string, scalar|\Stringable|null> $headers A null leaves the header out, but an
     *     `Idempotency-Key` of null is refused
     */
    public function __construct(
        public ?string $organizationId = null,
        public ?string $idempotencyKey = null,
        public ?string $locale = null,
        public ?int $timeout = null,
        public array $headers = [],
    ) {}
}
