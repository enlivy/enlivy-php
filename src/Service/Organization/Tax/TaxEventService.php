<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Tax;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\TaxEvent;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class TaxEventService extends AbstractService
{
    use HasRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'tax-events';
    protected const ?string RESOURCE_CLASS = TaxEvent::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'tax_filing_jurisdiction',
        'tax_type',
        'tax_filing_period',
    ];

    public const array AVAILABLE_FILTERS = [
        'direction',
        'source_type',
        'source_id',
        'category',
        'regime',
        'country_code',
        'organization_tax_filing_period_id',
        'is_reverse_charge',
        'tax_point_date_from',
        'tax_point_date_to',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     direction?: 'output'|'input'|\Enlivy\Enums\Tax\TaxEventDirections,
     *     source_type?: 'invoice'|'receipt'|'customs'|'bank_correction'|'authority'|'manual'|'baseline'
     *         |'cash_register_z_report'|\Enlivy\Enums\Tax\TaxEventSourceTypes,
     *     source_id?: string|null,
     *     category?: 'AE'|'E'|'S'|'Z'|'G'|'O'|'K'|'L'|'M'|'B'|\Enlivy\Enums\Tax\EuVatClasses|null,
     *     regime?: 'accrual'|'cash'|\Enlivy\Enums\Tax\TaxEventRegimes,
     *     country_code?: string,
     *     organization_tax_filing_period_id?: string|null,
     *     is_reverse_charge?: bool,
     *     tax_point_date_from?: string,
     *     tax_point_date_to?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<TaxEvent>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<TaxEvent> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): TaxEvent
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxEvent */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     direction: 'output'|'input'|\Enlivy\Enums\Tax\TaxEventDirections,
     *     source_type: 'customs'|'bank_correction'|'authority'|'manual'|'baseline'|\Enlivy\Enums\Tax\TaxEventSourceTypes,
     *     tax_point_date: string,
     *     base_amount: int|float|string,
     *     tax_amount: int|float|string,
     *     document_date?: string|null,
     *     document_series?: string|null,
     *     document_number?: string|null,
     *     document_type?: 'standard'|'reversal'|null,
     *     counterparty_registration_number?: string|null,
     *     counterparty_applies_cash_accounting?: bool|null,
     *     country_code?: string|null,
     *     scheme?: 'vat_registered'|'small_business_domestic'|'small_business_cross_border'|'oss_union'|'oss_non_union'
     *         |'ioss'|'not_registered'|'micro_enterprise'|'profit_tax'|'self_employed_income'|'employer'
     *         |\Enlivy\Enums\Tax\RegistrationSchemes|null,
     *     regime?: 'accrual'|'cash'|\Enlivy\Enums\Tax\TaxEventRegimes|null,
     *     is_reverse_charge?: bool|null,
     *     category?: 'AE'|'E'|'S'|'Z'|'G'|'O'|'K'|'L'|'M'|'B'|\Enlivy\Enums\Tax\EuVatClasses|null,
     *     rate?: int|float|string|null,
     *     currency?: string|null,
     *     counterparty_name?: string|null,
     *     counterparty_country_code?: string|null,
     *     counterparty_subdivision?: string|null,
     *     counterparty_vat_number?: string|null,
     *     counterparty_is_business?: bool|null,
     *     counterparty_is_vat_registered?: bool|null,
     *     supply_type?: 'goods'|'services'|'triangular'|\Enlivy\Enums\Tax\TaxEventSupplyTypes|null,
     *     deduction_rate?: int|float|string|null,
     *     transaction_count?: int|null,
     *     revenue_type?: 'interest'|'other_operating_income'|'other_financial_income'|'fixed_asset_sale'
     *         |'discounts_received'|'subsidy'|'insurance_compensation'|'provision_reversal'|'exchange_difference'
     *         |'dividends'|'foreign_income_taxed'|\Enlivy\Enums\Tax\TaxEventRevenueTypes|null,
     *     organization_bank_transaction_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `document_date` is required with `revenue_type`
     * - `revenue_type` is taken for a manual event of the direction output
     * - `organization_bank_transaction_id` is taken beside `revenue_type`
     */
    public function create(array $params, ?RequestOptions $opts = null): TaxEvent
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxEvent */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     direction?: 'output'|'input'|\Enlivy\Enums\Tax\TaxEventDirections,
     *     tax_point_date?: string,
     *     document_date?: string|null,
     *     document_series?: string|null,
     *     document_number?: string|null,
     *     document_type?: 'standard'|'reversal'|null,
     *     counterparty_registration_number?: string|null,
     *     counterparty_applies_cash_accounting?: bool|null,
     *     country_code?: string|null,
     *     scheme?: 'vat_registered'|'small_business_domestic'|'small_business_cross_border'|'oss_union'|'oss_non_union'
     *         |'ioss'|'not_registered'|'micro_enterprise'|'profit_tax'|'self_employed_income'|'employer'
     *         |\Enlivy\Enums\Tax\RegistrationSchemes|null,
     *     regime?: 'accrual'|'cash'|\Enlivy\Enums\Tax\TaxEventRegimes|null,
     *     is_reverse_charge?: bool|null,
     *     category?: 'AE'|'E'|'S'|'Z'|'G'|'O'|'K'|'L'|'M'|'B'|\Enlivy\Enums\Tax\EuVatClasses|null,
     *     rate?: int|float|string|null,
     *     base_amount?: int|float|string,
     *     tax_amount?: int|float|string,
     *     currency?: string|null,
     *     counterparty_name?: string|null,
     *     counterparty_country_code?: string|null,
     *     counterparty_subdivision?: string|null,
     *     counterparty_vat_number?: string|null,
     *     counterparty_is_business?: bool|null,
     *     counterparty_is_vat_registered?: bool|null,
     *     supply_type?: 'goods'|'services'|'triangular'|\Enlivy\Enums\Tax\TaxEventSupplyTypes|null,
     *     deduction_rate?: int|float|string|null,
     *     transaction_count?: int|null,
     *     revenue_type?: 'interest'|'other_operating_income'|'other_financial_income'|'fixed_asset_sale'
     *         |'discounts_received'|'subsidy'|'insurance_compensation'|'provision_reversal'|'exchange_difference'
     *         |'dividends'|'foreign_income_taxed'|\Enlivy\Enums\Tax\TaxEventRevenueTypes|null,
     *     organization_bank_transaction_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `document_date` is required with `revenue_type`
     * - `revenue_type` is taken for a manual event of the direction output
     * - `organization_bank_transaction_id` is taken beside `revenue_type`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): TaxEvent
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxEvent */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Give the documents issued between `date_from` and `date_to` their tax treatment and tax events. A dry run
     * unless `apply`. Writes 200 documents and examines 1,000 at most, from the first day on: `remaining` counts
     * those it did not reach, so ask for a shorter span.
     *
     * @param array{
     *     date_from: string,
     *     date_to?: string|null,
     *     apply?: bool,
     *     organization_id?: string|null,
     * } $params
     */
    public function extract(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/extract'), $params, $opts, EnlivyObject::class);
    }
}
