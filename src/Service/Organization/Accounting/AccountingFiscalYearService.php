<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Accounting;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\AccountingFiscalYear;
use Enlivy\Organization\AccountingProfitTaxAdjustment;
use Enlivy\Organization\AccountingStatementFact;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class AccountingFiscalYearService extends AbstractService
{
    use HasEventTrails;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'accounting/fiscal-years';
    protected const ?string RESOURCE_CLASS = AccountingFiscalYear::class;

    public const array AVAILABLE_INCLUDES = [];

    public const array PROFIT_TAX_ADJUSTMENT_INCLUDES = [
        'organization',
        'organization_accounting_fiscal_year',
        'organization_accounting_account',
        'organization_accounting_entry',
    ];

    public const array STATEMENT_FACT_INCLUDES = [
        'organization',
        'organization_accounting_fiscal_year',
    ];

    public const array AVAILABLE_FILTERS = [
        'bookkeeping_method',
        'chart',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     bookkeeping_method?: 'double_entry'|'single_entry'|\Enlivy\Enums\Accounting\BookkeepingMethods,
     *     chart?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     organization_id?: string|null,
     * } $params
     * @return Collection<AccountingFiscalYear>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingFiscalYear> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AccountingFiscalYear
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingFiscalYear */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * The same `start_date` sent again answers the year already opened.
     *
     * @param array{
     *     start_date: string,
     *     end_date?: string|null,
     *     takeover_date?: string|null,
     *     bookkeeping_method?: 'double_entry'|'single_entry'|\Enlivy\Enums\Accounting\BookkeepingMethods|null,
     *     chart?: string|null,
     *     reversal_method?: 'opposite_side'|'negative_amount'|\Enlivy\Enums\Accounting\ReversalMethods|null,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(array $params, ?RequestOptions $opts = null): AccountingFiscalYear
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingFiscalYear */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * Only `takeover_date` changes, the day documents are read from.
     *
     * @param array{takeover_date: string|null, organization_id?: string|null} $params
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): AccountingFiscalYear
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingFiscalYear */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * The register of receipts and payments, for books kept in single entry.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function register(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/register"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function fiscalRegister(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/fiscal-register"), $params, $opts, EnlivyObject::class);
    }

    /**
     * What the opening balances and the books before them disagree on.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function openingComparison(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/opening-comparison"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Counted from the first day of the year to `on`.
     *
     * @param array{on?: string, organization_id?: string|null} $params
     */
    public function profitTaxBase(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/profit-tax-base"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Each waits for a person to approve or dismiss it.
     *
     * @param array{
     *     on?: string|null,
     *     include?: string|array<value-of<self::PROFIT_TAX_ADJUSTMENT_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<AccountingProfitTaxAdjustment>
     */
    public function proposeProfitTaxAdjustments(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::PROFIT_TAX_ADJUSTMENT_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingProfitTaxAdjustment> */
        return $this->requestCollection('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/propose-profit-tax-adjustments"), $params, $opts, AccountingProfitTaxAdjustment::class);
    }

    /**
     * The figures a person stated for the annual statements.
     *
     * @param array{include?: string|array<value-of<self::STATEMENT_FACT_INCLUDES>>, organization_id?: string|null} $params
     * @return Collection<AccountingStatementFact>
     */
    public function statementFacts(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::STATEMENT_FACT_INCLUDES);
        $this->validateFilters($params, []);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingStatementFact> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/statement-facts"), $params, $opts, AccountingStatementFact::class);
    }

    /**
     * Each of `facts` replaces its cell, an empty figure removes it. Answers every fact of the year.
     *
     * @param array{
     *     facts: array<array{
     *         statement_row: string,
     *         statement_column: string,
     *         value: int|float|string|null,
     *     }>,
     *     include?: string|array<value-of<self::STATEMENT_FACT_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `facts`: a cell already stated is changed, one with a null `value` is removed, and one you leave out stays
     * @return Collection<AccountingStatementFact>
     */
    public function updateStatementFacts(string $id, array $params, ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::STATEMENT_FACT_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingStatementFact> */
        return $this->requestCollection('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/statement-facts"), $params, $opts, AccountingStatementFact::class);
    }
}
