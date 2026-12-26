<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Engagement;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\EngagementList;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Util\RequestOptions;

/**
 * People chosen by rules, read each time the list is used.
 *
 * @method EngagementList restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class EngagementListService extends AbstractService
{
    use HasEventTrails;
    use HasRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'engagement/lists';
    protected const ?string RESOURCE_CLASS = EngagementList::class;

    public const array AVAILABLE_INCLUDES = [
        'rules',
        'created_by_user',
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [];

    /**
     * @return Collection<EngagementList>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<EngagementList> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): EngagementList
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementList */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function create(array $params, ?RequestOptions $opts = null): EngagementList
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementList */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * The `rules` sent replace all of its own.
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): EngagementList
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementList */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Count and sample the people a set of `rules` matches. Saves nothing.
     */
    public function preview(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/preview'), $params, $opts, EnlivyObject::class);
    }
}
