<?php

declare(strict_types=1);

namespace Enlivy\Exception;

use Enlivy\Util\RetryAfter;

class RateLimitException extends ApiException
{
    /**
     * The seconds to wait before asking again.
     */
    public function retryAfter(): ?int
    {
        return RetryAfter::seconds($this->headers);
    }
}
