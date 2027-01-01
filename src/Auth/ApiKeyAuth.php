<?php

declare(strict_types=1);

namespace Enlivy\Auth;

use Enlivy\Util\Secret;

/**
 * @internal
 */
final readonly class ApiKeyAuth implements AuthHandlerInterface
{
    private Secret $apiKey;

    public function __construct(#[\SensitiveParameter] string $apiKey)
    {
        $this->apiKey = new Secret($apiKey);
    }

    public function getHeaders(): array
    {
        return [
            'Authorization' => "Bearer {$this->apiKey->reveal()}",
        ];
    }

    public function canRefresh(): bool
    {
        return false;
    }

    public function refreshAccessToken(): bool
    {
        return false;
    }

    public function __serialize(): array
    {
        return [];
    }

    public function __unserialize(#[\SensitiveParameter] array $data): void
    {
        $this->apiKey = new Secret(null);
    }
}
