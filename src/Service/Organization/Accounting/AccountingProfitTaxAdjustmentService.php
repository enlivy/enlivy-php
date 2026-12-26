<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Accounting;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\AccountingProfitTaxAdjustment;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class AccountingProfitTaxAdjustmentService extends AbstractService
{
    use HasEventTrails;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'accounting/profit-tax-adjustments';
    protected const ?string RESOURCE_CLASS = AccountingProfitTaxAdjustment::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_accounting_fiscal_year',
        'organization_accounting_account',
        'organization_accounting_entry',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_accounting_fiscal_year_id',
        'kind',
        'status',
        'organization_accounting_account_id',
        'adjusted_on_from',
        'adjusted_on_to',
    ];

    /**
     * @return Collection<AccountingProfitTaxAdjustment>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingProfitTaxAdjustment> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AccountingProfitTaxAdjustment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingProfitTaxAdjustment */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function create(array $params, ?RequestOptions $opts = null): AccountingProfitTaxAdjustment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingProfitTaxAdjustment */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function update(string $id, array $params, ?RequestOptions $opts = null): AccountingProfitTaxAdjustment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingProfitTaxAdjustment */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts, EnlivyObject::class);
    }

    public function approve(string $id, array $params = [], ?RequestOptions $opts = null): AccountingProfitTaxAdjustment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingProfitTaxAdjustment */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/approve"), $params, $opts);
    }

    /**
     * `dismissal_reason` is required.
     */
    public function dismiss(string $id, array $params, ?RequestOptions $opts = null): AccountingProfitTaxAdjustment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingProfitTaxAdjustment */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/dismiss"), $params, $opts);
    }
}
