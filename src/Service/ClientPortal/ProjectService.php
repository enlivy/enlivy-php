<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\Organization\Project;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Util\RequestOptions;

class ProjectService extends AbstractPortalService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = Project::class;

    public const array AVAILABLE_INCLUDES = [
        'deleted_by_user',
        'organization',
        'tag_ids',
        'access',
        'available_pipelines',
    ];

    public const array AVAILABLE_FILTERS = [
        'title',
        'description',
    ];

    /**
     * @param array{
     *     title?: string,
     *     description?: string,
     *     ids?: string|array<string>,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<Project>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params);
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Project> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'projects'), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Project
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Project */
        return $this->request('GET', $this->portalPath($orgId, "projects/{$this->segment($id)}"), $params, $opts);
    }
}
