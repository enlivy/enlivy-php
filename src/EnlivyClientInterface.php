<?php

declare(strict_types=1);

namespace Enlivy;

use Enlivy\Util\RequestOptions;

interface EnlivyClientInterface
{
    /**
     * Calls an operation, or gives one a parameter, that the SDK does not cover yet.
     *
     * @param array<int|string, mixed> $params
     */
    public function rawRequest(string $method, string $path, #[\SensitiveParameter] array $params = [], ?RequestOptions $opts = null): ApiResponse;

    /**
     * @internal
     */
    public function getRequestor(): ApiRequestor;

    public function getOrganizationId(): ?string;

    public function getApiBase(): string;
}
