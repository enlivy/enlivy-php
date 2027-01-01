<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Employment;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Employment;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type JurisdictionFields array{
 *     axis: 'work'|'payroll'|'social_security'|'tax'|\Enlivy\Enums\Employment\JurisdictionAxes,
 *     jurisdiction_code: string,
 *     jurisdiction_subdivision_iso_3166?: string|null,
 *     effective_from: string,
 *     effective_to?: string|null,
 *     source: 'contract'|'official_registry'|'user_asserted'|'migrated_inferred'|'unknown'
 *         |\Enlivy\Enums\Employment\FactSources,
 *     source_reference?: string|null,
 * }
 * @phpstan-type AgreementFields array{
 *     type: 'weekly_hours_opt_out'|'working_time_exemption'|\Enlivy\Enums\Employment\AgreementTypes,
 *     value?: string|null,
 *     effective_from: string,
 *     effective_to?: string|null,
 *     source: 'contract'|'official_registry'|'user_asserted'|'migrated_inferred'|'unknown'
 *         |\Enlivy\Enums\Employment\FactSources,
 *     source_reference?: string|null,
 * }
 */
class EmploymentService extends AbstractService
{
    use HasRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'employments';
    protected const ?string RESOURCE_CLASS = Employment::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_user',
        'organization_contract',
        'organization_employment_jurisdictions',
        'organization_employment_agreements',
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_user_id',
        'type',
        'active_on',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     organization_user_id?: string,
     *     type?: 'permanent'|'fixed_term'|'part_time'|'day_laborer'|'copyright'|'contractor'|'internship'
     *         |\Enlivy\Enums\Employment\Types,
     *     active_on?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<Employment>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Employment> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Employment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Employment */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_user_id: string,
     *     type: 'permanent'|'fixed_term'|'part_time'|'day_laborer'|'copyright'|'contractor'|'internship'
     *         |\Enlivy\Enums\Employment\Types,
     *     jurisdiction_code: string,
     *     timezone: string,
     *     job_title: string,
     *     organization_contract_id?: string|null,
     *     jurisdiction_subdivision_iso_3166?: string|null,
     *     workweek_start?: string|null,
     *     contract_number?: string|null,
     *     contract_date?: string|null,
     *     occupation_code?: string|null,
     *     work_site?: string|null,
     *     start_date?: string|null,
     *     start_date_source?: 'contract'|'official_registry'|'user_asserted'|'migrated_inferred'|'unknown'
     *         |\Enlivy\Enums\Employment\FactSources,
     *     end_date?: string|null,
     *     end_reason?: string|null,
     *     end_date_source?: 'contract'|'official_registry'|'user_asserted'|'migrated_inferred'|'unknown'
     *         |\Enlivy\Enums\Employment\FactSources|null,
     *     pay_period?: 'weekly'|'biweekly'|'semi_monthly'|'four_weekly'|'monthly'|\Enlivy\Enums\Employment\PayPeriods
     *         |null,
     *     registry_status?: 'unknown'|'not_required'|'required'|'confirmed'|\Enlivy\Enums\Employment\RegistryStatuses
     *         |null,
     *     registry_reference?: string|null,
     *     registry_last_verified_at?: string|null,
     *     jurisdictions?: array<JurisdictionFields>|null,
     *     agreements?: array<AgreementFields>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `start_date_source` is required with `start_date`
     * - `end_reason` and `end_date_source` are required with `end_date`
     * - `jurisdiction_subdivision_iso_3166` is a subdivision of `jurisdiction_code`
     */
    public function create(array $params, ?RequestOptions $opts = null): Employment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Employment */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     organization_user_id?: string,
     *     organization_contract_id?: string|null,
     *     type?: 'permanent'|'fixed_term'|'part_time'|'day_laborer'|'copyright'|'contractor'|'internship'
     *         |\Enlivy\Enums\Employment\Types,
     *     jurisdiction_code?: string,
     *     jurisdiction_subdivision_iso_3166?: string|null,
     *     timezone?: string,
     *     workweek_start?: string|null,
     *     contract_number?: string|null,
     *     contract_date?: string|null,
     *     occupation_code?: string|null,
     *     job_title?: string,
     *     work_site?: string|null,
     *     start_date?: string|null,
     *     start_date_source?: 'contract'|'official_registry'|'user_asserted'|'migrated_inferred'|'unknown'
     *         |\Enlivy\Enums\Employment\FactSources,
     *     end_date?: string|null,
     *     end_reason?: string|null,
     *     end_date_source?: 'contract'|'official_registry'|'user_asserted'|'migrated_inferred'|'unknown'
     *         |\Enlivy\Enums\Employment\FactSources|null,
     *     pay_period?: 'weekly'|'biweekly'|'semi_monthly'|'four_weekly'|'monthly'|\Enlivy\Enums\Employment\PayPeriods
     *         |null,
     *     registry_status?: 'unknown'|'not_required'|'required'|'confirmed'|\Enlivy\Enums\Employment\RegistryStatuses
     *         |null,
     *     registry_reference?: string|null,
     *     registry_last_verified_at?: string|null,
     *     jurisdictions?: array<JurisdictionFields>|null,
     *     agreements?: array<AgreementFields>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `jurisdictions` and `agreements`: what you send takes the place of every stored row, so send them all
     * In some cases:
     * - `start_date_source` is required with `start_date`
     * - `end_reason` and `end_date_source` are required with `end_date`
     * - `jurisdiction_subdivision_iso_3166` is a subdivision of `jurisdiction_code`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): Employment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Employment */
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
