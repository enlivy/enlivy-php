<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\DataExport;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class DataExportService extends AbstractService
{
    use HasFilters;
    use HasIncludes;

    protected const string RESOURCE = 'data-exports';
    protected const ?string RESOURCE_CLASS = DataExport::class;

    public const array AVAILABLE_INCLUDES = [];

    public const array AVAILABLE_FILTERS = [
        'type',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     type?: 'full'|'accounting_saga'|'working_time_timesheet'|'payroll_handoff'|'app_access'
     *         |\Enlivy\Enums\DataExport\Types,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     organization_id?: string|null,
     * } $params
     * @return Collection<DataExport>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<DataExport> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): DataExport
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var DataExport */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     type?: 'full'|'accounting_saga'|'working_time_timesheet'|'payroll_handoff'|'app_access'
     *         |\Enlivy\Enums\DataExport\Types,
     *     parameters?: array{
     *         date_from?: string|null,
     *         date_to?: string|null,
     *         month?: string|null,
     *         organization_employment_id?: string|null,
     *         profile?: 'generic_csv'|'nexus'|null,
     *     }|null,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `parameters.date_from` and `parameters.date_to` are required when `type` is `accounting_saga`, and refused
     *   otherwise
     * - `parameters.month` is required when `type` is `working_time_timesheet`, and required when `type` is
     *   `payroll_handoff`, and refused unless `type` is `working_time_timesheet` or `payroll_handoff`
     * - `parameters.organization_employment_id` is refused unless `type` is `working_time_timesheet` or
     *   `payroll_handoff`
     * - `parameters.profile` is refused unless `type` is `payroll_handoff`
     */
    public function create(array $params, ?RequestOptions $opts = null): DataExport
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var DataExport */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function retry(string $id, array $params = [], ?RequestOptions $opts = null): DataExport
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var DataExport */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/retry"), $params, $opts);
    }

    /**
     * Answers a link to the file, good for one hour, never the file's bytes.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function download(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/download"), $params, $opts, EnlivyObject::class);
    }
}
