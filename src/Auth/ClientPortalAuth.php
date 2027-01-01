<?php

declare(strict_types=1);

namespace Enlivy\Auth;

use Enlivy\Util\Secret;

/**
 * @internal
 */
final readonly class ClientPortalAuth implements AuthHandlerInterface
{
    private Secret $portalToken;

    public function __construct(#[\SensitiveParameter] string $portalToken)
    {
        $this->portalToken = new Secret($portalToken);
    }

    public function getHeaders(): array
    {
        return [
            'x-enlivy-client-api-key' => $this->portalToken->reveal(),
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
        $this->portalToken = new Secret(null);
    }
}
