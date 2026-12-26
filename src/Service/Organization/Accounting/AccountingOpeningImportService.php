<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Accounting;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\AccountingOpeningImport;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * A fiscal year's opening balances, read from the trial balance file of the program used before.
 */
class AccountingOpeningImportService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = AccountingOpeningImport::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_accounting_fiscal_year',
        'organization_accounting_entry',
        'created_by_user',
    ];

    public const array AVAILABLE_FILTERS = [];

    /**
     * @return Collection<AccountingOpeningImport>
     */
    public function list(string $fiscalYearId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingOpeningImport> */
        return $this->requestCollection('GET', $this->orgPath($orgId, "accounting/fiscal-years/{$fiscalYearId}/opening-imports"), $params, $opts);
    }

    public function retrieve(string $fiscalYearId, string $id, array $params = [], ?RequestOptions $opts = null): AccountingOpeningImport
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingOpeningImport */
        return $this->request('GET', $this->orgPath($orgId, "accounting/fiscal-years/{$fiscalYearId}/opening-imports/{$id}"), $params, $opts);
    }

    /**
     * Writes nothing. Answers every row with its state, the totals, what still blocks it and the `preview_hash`
     * that `create()` takes.
     */
    public function preview(string $fiscalYearId, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, "accounting/fiscal-years/{$fiscalYearId}/opening-imports/preview"), $params, $opts, EnlivyObject::class);
    }

    /**
     * `lastResponse()->json` carries `meta.opening_import`: whether the import was created, replaced or left unchanged.
     */
    public function create(string $fiscalYearId, array $params, ?RequestOptions $opts = null): AccountingOpeningImport
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingOpeningImport */
        return $this->request('POST', $this->orgPath($orgId, "accounting/fiscal-years/{$fiscalYearId}/opening-imports"), $params, $opts);
    }

    public function download(string $fiscalYearId, string $id, array $params = [], ?RequestOptions $opts = null): string
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, "accounting/fiscal-years/{$fiscalYearId}/opening-imports/{$id}/download"), $params, $opts);
    }
}
