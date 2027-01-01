<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Project;

use Enlivy\EnlivyObject;
use Enlivy\Collection;
use Enlivy\Organization\ProjectMember;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class ProjectMemberService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = ProjectMember::class;

    public const array AVAILABLE_INCLUDES = [
        'deleted_by_user',
        'organization',
        'organization_project',
        'organization_project_role',
        'organization_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_project_role_id',
    ];

    /**
     * @param array{
     *     organization_project_role_id?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<ProjectMember>
     */
    public function list(string $projectId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<ProjectMember> */
        return $this->requestCollection('GET', $this->orgPath($orgId, "projects/{$this->segment($projectId)}/members"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_user_id: string|null,
     *     organization_project_role_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(string $projectId, array $params, ?RequestOptions $opts = null): ProjectMember
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var ProjectMember */
        return $this->request('POST', $this->orgPath($orgId, "projects/{$this->segment($projectId)}/members"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $projectId, string $memberId, array $params = [], ?RequestOptions $opts = null): ProjectMember
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var ProjectMember */
        return $this->request('GET', $this->orgPath($orgId, "projects/{$this->segment($projectId)}/members/{$this->segment($memberId)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_user_id?: string,
     *     organization_project_role_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $projectId, string $memberId, array $params, ?RequestOptions $opts = null): ProjectMember
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var ProjectMember */
        return $this->request('PUT', $this->orgPath($orgId, "projects/{$this->segment($projectId)}/members/{$this->segment($memberId)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $projectId, string $memberId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, "projects/{$this->segment($projectId)}/members/{$this->segment($memberId)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Grant by naming the member in the path, for callers that already hold their id.
     *
     * @param array{
     *     organization_user_id?: string|null,
     *     organization_project_role_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function createForUser(string $projectId, string $organizationUserId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, "projects/{$this->segment($projectId)}/members/{$this->segment($organizationUserId)}"), $params, $opts);
    }
}
