<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\EnlivyObject;
use Enlivy\Collection;
use Enlivy\Organization\EventDelivery;
use Enlivy\Organization\EventDestination;
use Enlivy\Organization\EventSubscription;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type EventFields array{
 *     event: value-of<\Enlivy\Enums\EventDelivery\TriggerEvent>|\Enlivy\Enums\EventDelivery\TriggerEvent,
 *     includes?: array<string>|null,
 *     config?: array{message?: string|null}|null,
 * }
 */
class EventDestinationService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'event-destinations';
    protected const ?string RESOURCE_CLASS = EventDestination::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'deleted_by_user',
        'event_subscriptions',
        'event_deliveries',
    ];

    public const array AVAILABLE_FILTERS = [];

    public const array SUBSCRIPTION_FILTERS = [
        'organization_event_destination_id',
    ];

    public const array DELIVERY_FILTERS = [
        'organization_event_destination_id',
        'event',
        'status',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<EventDestination>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<EventDestination> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): EventDestination
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EventDestination */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     type?: 'webhook'|'slack'|null,
     *     name?: string|null,
     *     destination_url?: string|null,
     *     organization_api_credential_id?: string|null,
     *     config?: array{channel?: string|null}|null,
     *     api_version?: '2026-12-30'|null,
     *     is_active?: bool,
     *     events?: array<EventFields>,
     *     recipient_key?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `destination_url` is required when `type` is `webhook`
     * - `organization_api_credential_id` and `config.channel` are required when `type` is `slack`
     */
    public function create(array $params, ?RequestOptions $opts = null): EventDestination
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EventDestination */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     type?: 'webhook'|'slack'|null,
     *     name?: string|null,
     *     destination_url?: string|null,
     *     organization_api_credential_id?: string|null,
     *     config?: array{channel?: string|null}|null,
     *     api_version?: '2026-12-30'|null,
     *     is_active?: bool,
     *     events?: array<EventFields>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `events`: what you send takes the place of every stored row, so send them all
     * In some cases:
     * - `destination_url` is required when `type` is `webhook`
     * - `organization_api_credential_id` and `config.channel` are required when `type` is `slack`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): EventDestination
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EventDestination */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     organization_event_destination_id?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     organization_id?: string|null,
     * } $params
     * @return Collection<EventSubscription>
     */
    public function subscriptions(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params, self::SUBSCRIPTION_FILTERS);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<EventSubscription> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . '/subscriptions'), $params, $opts, EventSubscription::class);
    }

    /**
     * Filters: `organization_event_destination_id`, `event`, `status`,
     * `created_at_from`/`created_at_to`, `updated_at_from`/`updated_at_to`.
     *
     * @param array{
     *     ids?: string|array<string>,
     *     organization_event_destination_id?: string,
     *     event?: value-of<\Enlivy\Enums\EventDelivery\TriggerEvent>|\Enlivy\Enums\EventDelivery\TriggerEvent
     *         |array<value-of<\Enlivy\Enums\EventDelivery\TriggerEvent>|\Enlivy\Enums\EventDelivery\TriggerEvent>,
     *     status?: 'pending'|'success'|'failed'|'dropped'|'anomaly'|\Enlivy\Enums\EventDelivery\DeliveryStatus
     *         |array<'pending'|'success'|'failed'|'dropped'|'anomaly'|\Enlivy\Enums\EventDelivery\DeliveryStatus>,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both `created_at_from` and `created_at_to`, or neither: one alone is refused
     * @return Collection<EventDelivery>
     */
    public function deliveries(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params, self::DELIVERY_FILTERS);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<EventDelivery> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . '/deliveries'), $params, $opts, EventDelivery::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function retrieveDelivery(string $id, array $params = [], ?RequestOptions $opts = null): EventDelivery
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EventDelivery */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/deliveries/{$this->segment($id)}"), $params, $opts, EventDelivery::class);
    }

    /**
     * Send a test delivery, to prove the destination is reachable before events depend on it.
     *
     * @param array{
     *     event?: value-of<\Enlivy\Enums\EventDelivery\TriggerEvent>|\Enlivy\Enums\EventDelivery\TriggerEvent|null,
     *     api_version?: '2026-12-30'|null,
     *     organization_id?: string|null,
     * } $params
     */
    public function test(string $id, array $params = [], ?RequestOptions $opts = null): EventDelivery
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EventDelivery */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/test"), $params, $opts, EventDelivery::class);
    }

    /**
     * A new signing secret, in this one answer: `signing_secret` in plain text, or `sealed_signing_secret`
     * when `recipient_key` (an X25519 public key, base64url without padding) is sent. The previous secret
     * keeps verifying for the overlap. `create()` answers the first secret the same way; no other read does.
     *
     * @param array{
     *     recipient_key?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function rotateSecret(string $id, array $params = [], ?RequestOptions $opts = null): EventDestination
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EventDestination */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/rotate-secret"), $params, $opts);
    }
}
