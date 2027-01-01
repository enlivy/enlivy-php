<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Accounting;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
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
     * @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params
     * @return Collection<AccountingOpeningImport>
     */
    public function list(string $fiscalYearId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingOpeningImport> */
        return $this->requestCollection('GET', $this->orgPath($orgId, "accounting/fiscal-years/{$this->segment($fiscalYearId)}/opening-imports"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $fiscalYearId, string $id, array $params = [], ?RequestOptions $opts = null): AccountingOpeningImport
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingOpeningImport */
        return $this->request('GET', $this->orgPath($orgId, "accounting/fiscal-years/{$this->segment($fiscalYearId)}/opening-imports/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * Writes nothing. Answers every row with its state, the totals, what still blocks it and the `preview_hash`
     * that `create()` takes.
     *
     * @param array{
     *     source_file_name: string,
     *     balance_date?: string|null,
     *     mapping?: array{
     *         header_row?: int|null,
     *         delimiter?: ','|';'|'tab'|null,
     *         decimal_separator?: '.'|','|null,
     *         encoding?: 'utf-8'|'windows-1250'|'iso-8859-2'|'iso-8859-16'|null,
     *         columns?: array{
     *             code?: int|null,
     *             name?: int|null,
     *             balance_debit?: int|null,
     *             balance_credit?: int|null,
     *         }|null,
     *         accounts?: array<string>|null,
     *         partners?: array<string>|null,
     *         currencies?: array<array{currency: string, source_amount: int|float|string}>|null,
     *     }|null,
     *     organization_id?: string|null,
     * } $params
     */
    public function preview(string $fiscalYearId, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, "accounting/fiscal-years/{$this->segment($fiscalYearId)}/opening-imports/preview"), $params, $opts, EnlivyObject::class);
    }

    /**
     * `lastResponse()->json` carries `meta.opening_import`: whether the import was created, replaced or left unchanged.
     *
     * @param array{
     *     source_file_name: string,
     *     balance_date: string,
     *     mapping: array{
     *         header_row: int,
     *         delimiter?: ','|';'|'tab'|null,
     *         decimal_separator?: '.'|','|null,
     *         encoding?: 'utf-8'|'windows-1250'|'iso-8859-2'|'iso-8859-16'|null,
     *         columns: array{
     *             code: int,
     *             name?: int|null,
     *             balance_debit: int,
     *             balance_credit: int,
     *         },
     *         accounts?: array<string>|null,
     *         partners?: array<string>|null,
     *         currencies?: array<array{currency: string, source_amount: int|float|string}>|null,
     *     },
     *     preview_hash: string,
     *     post?: bool|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `preview_hash`: the `preview_hash` that `preview()` answered for the same file and mapping
     * In some cases:
     * - `mapping.decimal_separator` is required for a csv file
     */
    public function create(string $fiscalYearId, array $params, ?RequestOptions $opts = null): AccountingOpeningImport
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingOpeningImport */
        return $this->request('POST', $this->orgPath($orgId, "accounting/fiscal-years/{$this->segment($fiscalYearId)}/opening-imports"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function download(string $fiscalYearId, string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, "accounting/fiscal-years/{$this->segment($fiscalYearId)}/opening-imports/{$this->segment($id)}/download"), $params, $opts);
    }
}
