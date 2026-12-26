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

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AccountingFiscalYear
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingFiscalYear */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    /**
     * The same `start_date` sent again answers the year already opened.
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
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): AccountingFiscalYear
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingFiscalYear */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    /**
     * The register of receipts and payments, for books kept in single entry.
     */
    public function register(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/register"), $params, $opts, EnlivyObject::class);
    }

    public function fiscalRegister(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/fiscal-register"), $params, $opts, EnlivyObject::class);
    }

    /**
     * What the opening balances and the books before them disagree on.
     */
    public function openingComparison(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/opening-comparison"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Counted from the first day of the year to `on`.
     */
    public function profitTaxBase(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/profit-tax-base"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Each waits for a person to approve or dismiss it.
     *
     * @return Collection<AccountingProfitTaxAdjustment>
     */
    public function proposeProfitTaxAdjustments(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::PROFIT_TAX_ADJUSTMENT_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingProfitTaxAdjustment> */
        return $this->requestCollection('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/propose-profit-tax-adjustments"), $params, $opts, AccountingProfitTaxAdjustment::class);
    }

    /**
     * The figures a person stated for the annual statements.
     *
     * @return Collection<AccountingStatementFact>
     */
    public function statementFacts(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::STATEMENT_FACT_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingStatementFact> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/statement-facts"), $params, $opts, AccountingStatementFact::class);
    }

    /**
     * Each of `facts` replaces its cell, an empty figure removes it. Answers every fact of the year.
     *
     * @return Collection<AccountingStatementFact>
     */
    public function updateStatementFacts(string $id, array $params, ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::STATEMENT_FACT_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingStatementFact> */
        return $this->requestCollection('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$id}/statement-facts"), $params, $opts, AccountingStatementFact::class);
    }
}
