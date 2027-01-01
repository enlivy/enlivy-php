<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Tax;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\TaxRegistration;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class TaxRegistrationService extends AbstractService
{
    use HasRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'tax-registrations';
    protected const ?string RESOURCE_CLASS = TaxRegistration::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
    ];

    public const array AVAILABLE_FILTERS = [
        'country_code',
        'scheme',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     country_code?: string,
     *     scheme?: 'vat_registered'|'small_business_domestic'|'small_business_cross_border'|'oss_union'|'oss_non_union'
     *         |'ioss'|'not_registered'|'micro_enterprise'|'profit_tax'|'self_employed_income'|'employer'
     *         |\Enlivy\Enums\Tax\RegistrationSchemes,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<TaxRegistration>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<TaxRegistration> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): TaxRegistration
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxRegistration */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     country_code: string,
     *     scheme: 'vat_registered'|'small_business_domestic'|'small_business_cross_border'|'oss_union'|'oss_non_union'
     *         |'ioss'|'not_registered'|'micro_enterprise'|'profit_tax'|'self_employed_income'|'employer'
     *         |\Enlivy\Enums\Tax\RegistrationSchemes,
     *     effective_from: string,
     *     subdivision_iso_3166?: string|null,
     *     tax_family?: 'vat'|'sales_tax'|'income_tax'|'payroll'|\Enlivy\Enums\Tax\TaxFamilies,
     *     registration_number?: string|null,
     *     filing_frequency?: 'monthly'|'quarterly'|'semiannual'|'annual'|\Enlivy\Enums\Tax\FilingFrequencies|null,
     *     effective_to?: string|null,
     *     cash_accounting_from?: string|null,
     *     cash_accounting_to?: string|null,
     *     exemption_vatex_code?: value-of<\Enlivy\Enums\Tax\PeppolVatexCodes>|\Enlivy\Enums\Tax\PeppolVatexCodes|null,
     *     exemption_reason_lang_map?: array<string, mixed>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `scheme` is `micro_enterprise`, `profit_tax`, `self_employed_income` or `not_registered` for `income_tax`,
     *   employer or `not_registered` for payroll, `not_registered` for `sales_tax`, and `not_registered` or any other
     *   for vat
     * - `registration_number` and `filing_frequency` are refused when `scheme` is `not_registered`
     * - `cash_accounting_from` and `cash_accounting_to` are refused unless `scheme` is `vat_registered`
     * - `exemption_vatex_code` and `exemption_reason_lang_map` are refused unless `scheme` is
     *   `small_business_domestic`, `small_business_cross_border` or `not_registered`
     */
    public function create(array $params, ?RequestOptions $opts = null): TaxRegistration
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxRegistration */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     country_code?: string,
     *     subdivision_iso_3166?: string|null,
     *     tax_family?: 'vat'|'sales_tax'|'income_tax'|'payroll'|\Enlivy\Enums\Tax\TaxFamilies,
     *     scheme?: 'vat_registered'|'small_business_domestic'|'small_business_cross_border'|'oss_union'|'oss_non_union'
     *         |'ioss'|'not_registered'|'micro_enterprise'|'profit_tax'|'self_employed_income'|'employer'
     *         |\Enlivy\Enums\Tax\RegistrationSchemes,
     *     registration_number?: string|null,
     *     filing_frequency?: 'monthly'|'quarterly'|'semiannual'|'annual'|\Enlivy\Enums\Tax\FilingFrequencies|null,
     *     effective_from?: string,
     *     effective_to?: string|null,
     *     cash_accounting_from?: string|null,
     *     cash_accounting_to?: string|null,
     *     exemption_vatex_code?: value-of<\Enlivy\Enums\Tax\PeppolVatexCodes>|\Enlivy\Enums\Tax\PeppolVatexCodes|null,
     *     exemption_reason_lang_map?: array<string, mixed>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `scheme` is `micro_enterprise`, `profit_tax`, `self_employed_income` or `not_registered` for `income_tax`,
     *   employer or `not_registered` for payroll, `not_registered` for `sales_tax`, and `not_registered` or any other
     *   for vat
     * - `registration_number` and `filing_frequency` are refused when `scheme` is `not_registered`
     * - `cash_accounting_from` and `cash_accounting_to` are refused unless `scheme` is `vat_registered`
     * - `exemption_vatex_code` and `exemption_reason_lang_map` are refused unless `scheme` is
     *   `small_business_domestic`, `small_business_cross_border` or `not_registered`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): TaxRegistration
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxRegistration */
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
     * Suggested registrations derived from the organization's profile and
     * transaction footprint. Returns raw suggestion rows (not persisted).
     *
     * @param array{organization_id?: string|null} $params
     */
    public function suggested(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/suggested'), $params, $opts, EnlivyObject::class);
    }
}
