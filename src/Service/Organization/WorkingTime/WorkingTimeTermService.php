<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\WorkingTime;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\WorkingTimeTerm;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Util\RequestOptions;

class WorkingTimeTermService extends AbstractService
{
    use HasRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'working-time-terms';
    protected const ?string RESOURCE_CLASS = WorkingTimeTerm::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_employment',
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_employment_id',
        'effective_on',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     organization_employment_id?: string,
     *     effective_on?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<WorkingTimeTerm>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<WorkingTimeTerm> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): WorkingTimeTerm
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var WorkingTimeTerm */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_employment_id: string,
     *     effective_from: string,
     *     norm_hours_per_day: int|float|string,
     *     norm_days_per_week: int|float|string,
     *     unit: 'hours'|'days'|\Enlivy\Enums\WorkingTime\TermUnits,
     *     effective_to?: string|null,
     *     schedule_pattern?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(array $params, ?RequestOptions $opts = null): WorkingTimeTerm
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var WorkingTimeTerm */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     effective_from?: string,
     *     effective_to?: string|null,
     *     norm_hours_per_day?: int|float|string,
     *     norm_days_per_week?: int|float|string,
     *     unit?: 'hours'|'days'|\Enlivy\Enums\WorkingTime\TermUnits,
     *     schedule_pattern?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): WorkingTimeTerm
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var WorkingTimeTerm */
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
