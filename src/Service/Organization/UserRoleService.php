<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\UserRole;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasRecordRestore;
use Enlivy\Service\Concern\HasTagging;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/** @method UserRole restore(string $id, array $params = [], ?RequestOptions $opts = null) */
class UserRoleService extends AbstractService
{
    use HasRecordRestore;
    use HasTagging;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'user-roles';
    protected const ?string RESOURCE_CLASS = UserRole::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'user_role',
        'deleted_by_user',
        'tag_ids',
    ];

    /**
     * `manageable` keeps the roles the caller may hand out, edit or delete.
     */
    public const array AVAILABLE_FILTERS = [
        'manageable',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     tag_ids?: string|array<string>,
     *     manageable?: bool,
     *     q_in?: string|array<string>,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<UserRole>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<UserRole> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): UserRole
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var UserRole */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     name: string,
     *     alias: string,
     *     description?: string|null,
     *     can_be_invoicing?: bool,
     *     can_be_invoiced?: bool,
     *     is_business_entity?: bool,
     *     can_use_backoffice?: bool,
     *     has_full_backoffice_access?: bool,
     *     can_be_payrolled?: bool,
     *     parent_organization_user_role_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `has_full_backoffice_access` is true only beside `can_use_backoffice` true
     */
    public function create(array $params, ?RequestOptions $opts = null): UserRole
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var UserRole */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     name?: string,
     *     alias?: string,
     *     description?: string|null,
     *     can_be_invoicing?: bool,
     *     can_be_invoiced?: bool,
     *     is_business_entity?: bool,
     *     can_use_backoffice?: bool,
     *     has_full_backoffice_access?: bool,
     *     can_be_payrolled?: bool,
     *     parent_organization_user_role_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `has_full_backoffice_access` is true only beside `can_use_backoffice` true
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): UserRole
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var UserRole */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
