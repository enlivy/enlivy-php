<?php

declare(strict_types=1);

namespace Enlivy\Util;

/**
 * A record serialized by 5.0.0 holds one, and some readers of a cache or a queue refuse a class that is missing.
 *
 * @internal
 */
final class Set
{
    /** @var array<string, true> @phpstan-ignore property.onlyWritten */
    private array $items = [];
}
