<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Helpdesk;

use Enlivy\Collection;
use Enlivy\Exception\NotFoundException;
use Enlivy\EnlivyObject;
use Enlivy\Organization\HelpdeskTeammate;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * Seats on the desk. A teammate is always an organization user who can sign in, and
 * creating one consumes a seat from the helpdesk pack.
 */
class HelpdeskTeammateService extends AbstractService
{
    use HasIncludes;
    use HasFilters;
    protected const string RESOURCE = 'helpdesk/teammates';
    protected const ?string RESOURCE_CLASS = HelpdeskTeammate::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_user',
        'owned_inboxes',
    ];

    public const array AVAILABLE_FILTERS = [
        'is_available',
        'organization_helpdesk_team_id',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     is_available?: bool,
     *     organization_helpdesk_team_id?: string,
     *     q_in?: array<string>,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<HelpdeskTeammate>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<HelpdeskTeammate> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * The caller's own seat, or null when they have none.
     *
     * @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params
     */
    public function me(array $params = [], ?RequestOptions $opts = null): ?HelpdeskTeammate
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        try {
            /** @var HelpdeskTeammate */
            return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/me'), $params, $opts);
        } catch (NotFoundException) {
            return null;
        }
    }

    /**
     * Saves the caller's own `notification_preferences`; open to anyone with a seat.
     *
     * @param array{
     *     notification_preferences: array<bool|null>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function updateMe(array $params, ?RequestOptions $opts = null): HelpdeskTeammate
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskTeammate */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . '/me'), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): HelpdeskTeammate
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskTeammate */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_user_id: string,
     *     display_name?: string|null,
     *     timezone?: string|null,
     *     is_available?: bool,
     *     away_until?: string|null,
     *     away_reassign_enabled?: bool,
     *     notification_preferences?: array<bool|null>|null,
     *     max_active_conversations?: int|null,
     *     schedule?: array<mixed>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(array $params, ?RequestOptions $opts = null): HelpdeskTeammate
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskTeammate */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     display_name?: string|null,
     *     timezone?: string|null,
     *     is_available?: bool,
     *     away_until?: string|null,
     *     away_reassign_enabled?: bool,
     *     notification_preferences?: array<bool|null>|null,
     *     max_active_conversations?: int|null,
     *     schedule?: array<mixed>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): HelpdeskTeammate
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskTeammate */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * The desk answers a delete with a status envelope rather than the deleted row.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
