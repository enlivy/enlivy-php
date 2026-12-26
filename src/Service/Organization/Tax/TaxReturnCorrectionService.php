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

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): TaxReturnCorrection
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxReturnCorrection */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function create(array $params, ?RequestOptions $opts = null): TaxReturnCorrection
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxReturnCorrection */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function approve(string $id, array $params = [], ?RequestOptions $opts = null): TaxReturnCorrection
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxReturnCorrection */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/approve"), $params, $opts);
    }

    /**
     * `reason` is required.
     */
    public function dismiss(string $id, array $params, ?RequestOptions $opts = null): TaxReturnCorrection
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxReturnCorrection */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/dismiss"), $params, $opts);
    }
}
