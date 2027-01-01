<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Prospect;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\ProspectActivity;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class ProspectActivityService extends AbstractService
{
    use HasRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'prospect-activities';
    protected const ?string RESOURCE_CLASS = ProspectActivity::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_prospect',
        'performed_by_organization_user',
        'organization_report',
        'organization_file',
        'organization_prospect_stage_path',
        'created_by_user',
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_prospect_id',
        'organization_report_id',
        'organization_file_id',
        'organization_prospect_stage_path_id',
        'performed_by_organization_user_id',
        'activity_at_from',
        'activity_at_to',
        'created_at_from',
        'created_at_to',
    ];

    /**
     * @param array{
     *     organization_prospect_id?: string,
     *     performed_by_organization_user_id?: string,
     *     organization_report_id?: string,
     *     organization_file_id?: string,
     *     organization_prospect_stage_path_id?: string,
     *     activity_at_from?: string,
     *     activity_at_to?: string,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     ids?: string|array<string>,
     *     deleted?: -1|0|1,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both ends of a range, or neither: one alone is refused. They are `activity_at_from` and `activity_at_to`,
     *   `created_at_from` and `created_at_to`
     * @return Collection<ProspectActivity>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<ProspectActivity> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): ProspectActivity
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ProspectActivity */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_prospect_id: string,
     *     title: string,
     *     performed_by_organization_user_id?: string|null,
     *     organization_report_id?: string|null,
     *     organization_file_id?: string|null,
     *     description?: string|null,
     *     outcome?: string|null,
     *     activity_at?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(array $params, ?RequestOptions $opts = null): ProspectActivity
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ProspectActivity */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     organization_prospect_id?: string,
     *     performed_by_organization_user_id?: string|null,
     *     organization_report_id?: string|null,
     *     organization_file_id?: string|null,
     *     title?: string,
     *     description?: string|null,
     *     outcome?: string|null,
     *     activity_at?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): ProspectActivity
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ProspectActivity */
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
