<?php

declare(strict_types=1);

namespace Enlivy\Service\Concern;

use Enlivy\Exception\InvalidArgumentException;

/**
 * @internal
 */
trait HasFilters
{
    /**
     * Global filters accepted by all list endpoints.
     * Handled globally by the API, so they do not need to be declared in
     * each service's AVAILABLE_FILTERS constant.
     */
    public const array GLOBAL_FILTERS = [
        'q',
        'q_in',
        'ids',
        'order_by',
        'order',
        'page',
        'per_page',
        'limit',
        'deleted',
        'tag_ids',
    ];

    /**
     * Parameter keys that are not filters and should be skipped during validation.
     */
    private const array BYPASS_KEYS = [
        'include',
        'include_meta',
        'organization_id',
    ];

    /**
     * Validate filter parameters against AVAILABLE_FILTERS, or against $available for an endpoint that takes a different set.
     *
     * Allows all global filters (q, ids, page, per_page, etc.) automatically.
     * Only resource-specific filters need to be declared in AVAILABLE_FILTERS.
     *
     * @param array<string, mixed> $params
     * @param list<string>|null $available
     *
     * @throws InvalidArgumentException If any filter parameter is not recognized.
     */
    protected function validateFilters(array $params, ?array $available = null): void
    {
        // @phpstan-ignore classConstant.notFound (a service that always passes $available has none)
        $availableFilters = $available ?? static::AVAILABLE_FILTERS;

        $allowed = array_merge(
            self::GLOBAL_FILTERS,
            self::BYPASS_KEYS,
            $availableFilters,
        );

        $invalid = array_diff(array_keys($params), $allowed);

        if (count($invalid) > 0) {
            throw new InvalidArgumentException(
                sprintf(
                    'Unknown filter(s): %s. Available filters for this resource: %s (plus global filters: %s)',
                    implode(', ', $invalid),
                    count($availableFilters) > 0
                        ? implode(', ', $availableFilters)
                        : '(none)',
                    implode(', ', self::GLOBAL_FILTERS),
                ),
            );
        }
    }
}
