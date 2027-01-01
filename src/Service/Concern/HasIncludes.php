<?php

declare(strict_types=1);

namespace Enlivy\Service\Concern;

use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Util\Query;

/**
 * @internal
 */
trait HasIncludes
{
    /**
     * Validate the 'include' parameter against AVAILABLE_INCLUDES, or against $available for an endpoint
     * that accepts a different set.
     *
     * Accepts a list (['a', 'b'], or a collection), a comma-separated text ('a,b') and an enum.
     * Lists are normalized to comma-separated strings for the API.
     *
     * @param array<string, mixed> $params
     * @param list<string>|null $available
     *
     * @throws InvalidArgumentException If an include is not in AVAILABLE_INCLUDES, or is a value no query can carry.
     */
    protected function validateIncludes(array &$params, ?array $available = null): void
    {
        if (!isset($params['include'])) {
            return;
        }

        // @phpstan-ignore classConstant.notFound (a service that always passes $available has none)
        $availableIncludes = $available ?? static::AVAILABLE_INCLUDES;

        $include = Query::sendable(['include' => $params['include']])['include'];

        $requested = is_array($include)
            ? $include
            : array_map('trim', explode(',', (string) $include));

        foreach ($requested as $name) {
            if (!is_string($name) && $name !== false) {
                throw new InvalidArgumentException(
                    '"include" holds a value of type ' . get_debug_type($name) . ' in its list. Pass the names of the includes as texts.',
                );
            }
        }

        $requested = array_filter($requested, static fn(string|false $name): bool => $name !== '' && $name !== false);

        $invalid = array_diff($requested, $availableIncludes);

        if (count($invalid) > 0) {
            throw new InvalidArgumentException(
                sprintf(
                    'Invalid include(s): %s. Available includes for this resource: %s',
                    implode(', ', $invalid),
                    implode(', ', $availableIncludes),
                ),
            );
        }

        $params['include'] = is_array($include) ? implode(',', $requested) : (string) $include;
    }
}
