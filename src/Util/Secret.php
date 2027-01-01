<?php

declare(strict_types=1);

namespace Enlivy\Util;

use Enlivy\Exception\InvalidArgumentException;

/**
 * A credential kept outside the object that holds it, so no dump, export or serialization of that object carries it.
 *
 * @internal
 */
final class Secret
{
    /** @var \WeakMap<self, string>|null */
    private static ?\WeakMap $values = null;

    public function __construct(#[\SensitiveParameter] ?string $value)
    {
        self::$values ??= new \WeakMap();

        if ($value !== null) {
            self::$values[$this] = $value;
        }
    }

    /**
     * @throws InvalidArgumentException When the object holding it was unserialized
     */
    public function reveal(): string
    {
        return self::$values[$this] ?? throw new InvalidArgumentException(
            'This client was unserialized, which does not keep its credentials. Create a new client.',
        );
    }

    private function __clone() {}
}
