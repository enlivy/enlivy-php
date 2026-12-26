<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Accounting;

use Enlivy\EnlivyObject;
use Enlivy\Service\AbstractService;
use Enlivy\Util\RequestOptions;

/**
 * The documents of the books, read for a span of days inside one fiscal year or one set of books.
 *
 * Each answers a `header`, whether it `is_draft`, its `sign_offs` and the columns it prints, and takes `locale`.
 * A long one answers `next_cursor`: send it back as `cursor`. To have one as a file, name its
 * `book_document_kind` and `format` in `accountingBookFiles->create()`, with these parameters under `parameters`.
 */
class AccountingBookService extends AbstractService
{
    protected const string RESOURCE = 'accounting/books';

    /**
     * Takes `date_from`, `date_to`, `level` and `form`.
     */
    public function trialBalance(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/trial-balance'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Takes `date_from`, `date_to` and `organization_accounting_journal_id`.
     */
    public function journal(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/journal'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Takes `date_from`, `date_to`, `level` and `organization_accounting_account_ids`.
     */
    public function generalLedger(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/general-ledger'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Takes `organization_accounting_account_id`, `date_from`, `date_to`, `organization_user_id` and
     * `source_currency`.
     */
    public function accountStatement(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/account-statement'), $params, $opts, EnlivyObject::class);
    }

    /**
     * The bank or cash journal of one account. Takes `organization_accounting_account_id`, `date_from` and
     * `date_to`.
     */
    public function moneyJournal(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/money-journal'), $params, $opts, EnlivyObject::class);
    }

    /**
     * What customers and suppliers owe on a day, aged. Takes `on`, `date_from`, `control_of`,
     * `organization_accounting_account_id`, `source_currency`, `only_open` and `age_buckets`.
     */
    public function partnerBalances(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/partner-balances'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Takes `organization_user_id`, `date_from`, `date_to`, `source_currency` and `age_buckets`.
     */
    public function partnerStatement(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/partner-statement'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Takes `organization_accounting_fiscal_year_id` and `on`.
     */
    public function inventoryRegister(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/inventory-register'), $params, $opts, EnlivyObject::class);
    }

    /**
     * The annual statements. Takes `organization_accounting_fiscal_year_id`.
     */
    public function financialStatements(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/financial-statements'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Takes `organization_asset_type_id`, `organization_asset_place_id`, `date_from` and `date_to`.
     */
    public function goodsCard(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/goods-card'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Takes `organization_asset_place_id`, `date_from` and `date_to`.
     */
    public function goodsBalance(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/goods-balance'), $params, $opts, EnlivyObject::class);
    }
}
