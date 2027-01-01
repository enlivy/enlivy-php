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
     * @param array{
     *     ids?: string|array<string>,
     *     organization_accounting_fiscal_year_id?: string,
     *     kind?: string,
     *     status?: 'proposed'|'approved'|'dismissed'|\Enlivy\Enums\Accounting\ProfitTaxAdjustmentStatuses,
     *     organization_accounting_account_id?: string,
     *     adjusted_on_from?: string,
     *     adjusted_on_to?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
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

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AccountingProfitTaxAdjustment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingProfitTaxAdjustment */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     kind: string,
     *     adjusted_on: string,
     *     amount: int|float|string,
     *     reason: string,
     *     organization_accounting_account_id?: string|null,
     *     organization_accounting_entry_id?: string|null,
     *     source_type?: 'invoice'|'receipt'|'bank_transaction'|'bank_transaction_connection'|'payslip'|'asset_movement'
     *         |'cash_register_z_report'|null,
     *     source_id?: string|null,
     *     description?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `source_type` and `source_id` are sent together
     * - `kind` is one of the kinds of the country of the organization
     */
    public function create(array $params, ?RequestOptions $opts = null): AccountingProfitTaxAdjustment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingProfitTaxAdjustment */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     kind?: string,
     *     adjusted_on?: string,
     *     amount?: int|float|string,
     *     organization_accounting_account_id?: string|null,
     *     organization_accounting_entry_id?: string|null,
     *     source_type?: 'invoice'|'receipt'|'bank_transaction'|'bank_transaction_connection'|'payslip'|'asset_movement'
     *         |'cash_register_z_report'|null,
     *     source_id?: string|null,
     *     description?: string|null,
     *     reason?: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `source_type` and `source_id` are sent together
     * - `kind` is one of the kinds of the country of the organization
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): AccountingProfitTaxAdjustment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingProfitTaxAdjustment */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * @param array{
     *     reason?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `reason` is required for a kind that asks for a reason when the adjustment holds none
     */
    public function approve(string $id, array $params = [], ?RequestOptions $opts = null): AccountingProfitTaxAdjustment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingProfitTaxAdjustment */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/approve"), $params, $opts);
    }

    /**
     * `dismissal_reason` is required.
     *
     * @param array{
     *     dismissal_reason: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function dismiss(string $id, array $params, ?RequestOptions $opts = null): AccountingProfitTaxAdjustment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingProfitTaxAdjustment */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/dismiss"), $params, $opts);
    }
}
