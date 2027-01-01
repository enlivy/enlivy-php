<?php

declare(strict_types=1);

namespace Enlivy\Service\Concern;

use Enlivy\Collection;
use Enlivy\Organization\EventTrail;
use Enlivy\Util\RequestOptions;

/**
 * Read-only access to a resource's event trail (its audit history).
 *
 * Mixed into services whose endpoint exposes a nested `event-trails` collection.
 *
 * @internal
 */
trait HasEventTrails
{
    public const array EVENT_TRAIL_INCLUDES = [
        'changes',
        'actor_organization_user',
        'charge_log',
    ];

    public const array EVENT_TRAIL_FILTERS = [
        'subject_id',
        'actor_organization_user_id',
        'occurred_from',
        'occurred_to',
        'event_type',
        'origin',
    ];

    /**
     * Filters: `subject_id`, `event_type`, `origin`, `occurred_from`, `occurred_to`.
     *
     * @param array{
     *     ids?: string|array<string>,
     *     subject_id?: string,
     *     actor_organization_user_id?: string,
     *     occurred_from?: string,
     *     occurred_to?: string,
     *     event_type?: value-of<\Enlivy\Enums\EventTrail\EventType>|\Enlivy\Enums\EventTrail\EventType
     *         |array<value-of<\Enlivy\Enums\EventTrail\EventType>|\Enlivy\Enums\EventTrail\EventType>,
     *     origin?: 'back_office'|'client_portal'|'cron'|'webhook'|'system'|\Enlivy\Enums\EventTrail\Origin
     *         |array<'back_office'|'client_portal'|'cron'|'webhook'|'system'|\Enlivy\Enums\EventTrail\Origin>,
     *     limit?: int,
     *     page?: int,
     *     include?: string|array<value-of<self::EVENT_TRAIL_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<EventTrail>
     */
    public function eventTrails(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::EVENT_TRAIL_INCLUDES);
        $this->validateFilters($params, self::EVENT_TRAIL_FILTERS);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<EventTrail> */
        return $this->requestCollection('GET', $this->orgPath($orgId, static::RESOURCE . '/event-trails'), $params, $opts, EventTrail::class);
    }

    /** @param array{include?: string|array<value-of<self::EVENT_TRAIL_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieveEventTrail(string $id, array $params = [], ?RequestOptions $opts = null): EventTrail
    {
        $this->validateIncludes($params, self::EVENT_TRAIL_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EventTrail */
        return $this->request('GET', $this->orgPath($orgId, static::RESOURCE . "/event-trails/{$this->segment($id)}"), $params, $opts, EventTrail::class);
    }
}
