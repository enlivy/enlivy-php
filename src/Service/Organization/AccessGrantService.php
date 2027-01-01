<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\AccessGrant;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class AccessGrantService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'access-grants';
    protected const ?string RESOURCE_CLASS = AccessGrant::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_project',
        'organization_resource_bundle',
        'grantee_user_role',
        'grantee_project_role',
        'grantee_person',
    ];

    public const array AVAILABLE_FILTERS = [
        'grantee_type',
        'grantee_id',
        'organization_project_id',
        'organization_resource_bundle_id',
        'resource_type',
        'resource_id',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     include_meta?: 'navigation'|array<'navigation'>,
     *     grantee_type?: 'user_role'|'project_role'|'project_member'|'person'|\Enlivy\Enums\Access\GranteeTypes,
     *     grantee_id?: string,
     *     organization_project_id?: string,
     *     organization_resource_bundle_id?: string,
     *     resource_type?: 'report_schema'|'playbook'|'guideline'|'prospect_pipeline'|\Enlivy\Enums\Access\ResourceTypes,
     *     resource_id?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<AccessGrant>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccessGrant> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AccessGrant
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccessGrant */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     grantee_type: 'user_role'|'project_role'|'project_member'|'person'|\Enlivy\Enums\Access\GranteeTypes,
     *     resource_type: 'report_schema'|'playbook'|'guideline'|'prospect_pipeline'|\Enlivy\Enums\Access\ResourceTypes,
     *     abilities: array<string>,
     *     grantee_id?: string|null,
     *     organization_project_id?: string|null,
     *     organization_resource_bundle_id?: string|null,
     *     resource_id?: string|null,
     *     settings?: array{edit_window_seconds?: int|null}|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `grantee_id` is required unless `grantee_type` is `project_member`, and refused then
     * - `organization_project_id` is required when `grantee_type` is `project_role` or `project_member`, without
     *   `organization_resource_bundle_id`, and required when `resource_type` is `prospect_pipeline`, without
     *   `organization_resource_bundle_id`
     * - `abilities` is the abilities of the `resource_type`
     * - `organization_resource_bundle_id` is refused with `organization_project_id`
     * - `settings.edit_window_seconds` is refused unless `resource_type` is `report_schema`
     */
    public function create(array $params, ?RequestOptions $opts = null): AccessGrant
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccessGrant */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * Only `abilities` and `settings` change; delete and recreate a grant to point it elsewhere.
     *
     * @param array{
     *     abilities?: array<string>,
     *     settings?: array{edit_window_seconds?: int|null}|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `abilities` is the abilities of the `resource_type`
     * - `settings.edit_window_seconds` is taken for a grant on a `report_schema`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): AccessGrant
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccessGrant */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
