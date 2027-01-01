<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Tax;

use Enlivy\Collection;
use Enlivy\Organization\TaxReturnCorrection;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * An amount found after a return was filed, which a later return of the same kind states.
 */
class TaxReturnCorrectionService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'tax-filings/corrections';
    protected const ?string RESOURCE_CLASS = TaxReturnCorrection::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'tax_return_file',
        'declared_in_tax_return_file',
        'created_by_user',
        'approved_by_user',
        'dismissed_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_tax_return_file_id',
        'status',
        'source',
    ];

    /**
     * @param array{
     *     organization_tax_return_file_id?: string,
     *     status?: 'proposed'|'approved'|'dismissed'|'declared'|\Enlivy\Enums\Tax\TaxReturnCorrectionStatuses,
     *     source?: 'detected'|'stated'|\Enlivy\Enums\Tax\TaxReturnCorrectionSources,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<TaxReturnCorrection>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<TaxReturnCorrection> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): TaxReturnCorrection
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxReturnCorrection */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_tax_return_file_id: string,
     *     line_key: string,
     *     reason: string,
     *     base_amount?: int|float|string|null,
     *     tax_amount?: int|float|string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `line_key`: the line of the filed return, by its key in the file, such as `R9`
     * In some cases:
     * - `base_amount` is required without `tax_amount`
     * - `tax_amount` is required without `base_amount`
     */
    public function create(array $params, ?RequestOptions $opts = null): TaxReturnCorrection
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxReturnCorrection */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     reason?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function approve(string $id, array $params = [], ?RequestOptions $opts = null): TaxReturnCorrection
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxReturnCorrection */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/approve"), $params, $opts);
    }

    /**
     * `reason` is required.
     *
     * @param array{
     *     reason: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function dismiss(string $id, array $params, ?RequestOptions $opts = null): TaxReturnCorrection
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxReturnCorrection */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/dismiss"), $params, $opts);
    }
}
