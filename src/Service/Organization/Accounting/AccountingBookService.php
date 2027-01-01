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
     *
     * @param array{
     *     date_from: string,
     *     date_to: string,
     *     level?: 'synthetic'|'analytic'|'partner'|\Enlivy\Enums\Accounting\TrialBalanceLevels,
     *     form?: 'four_equalities'|'five_equalities'|\Enlivy\Enums\Accounting\TrialBalanceForms,
     *     locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro',
     *     cursor?: string,
     *     limit?: int,
     *     organization_id?: string|null,
     * } $params
     */
    public function trialBalance(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/trial-balance'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Takes `date_from`, `date_to` and `organization_accounting_journal_id`.
     *
     * @param array{
     *     date_from: string,
     *     date_to: string,
     *     organization_accounting_journal_id?: string,
     *     locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro',
     *     cursor?: string,
     *     limit?: int,
     *     organization_id?: string|null,
     * } $params
     */
    public function journal(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/journal'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Takes `date_from`, `date_to`, `level` and `organization_accounting_account_ids`.
     *
     * @param array{
     *     date_from: string,
     *     date_to: string,
     *     level?: 'synthetic'|'analytic',
     *     organization_accounting_account_ids?: array<string>,
     *     locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro',
     *     cursor?: string,
     *     limit?: int,
     *     organization_id?: string|null,
     * } $params
     */
    public function generalLedger(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/general-ledger'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Takes `organization_accounting_account_id`, `date_from`, `date_to`, `organization_user_id` and
     * `source_currency`.
     *
     * @param array{
     *     organization_accounting_account_id: string,
     *     date_from: string,
     *     date_to: string,
     *     organization_user_id?: string,
     *     source_currency?: string,
     *     locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro',
     *     cursor?: string,
     *     limit?: int,
     *     organization_id?: string|null,
     * } $params
     */
    public function accountStatement(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/account-statement'), $params, $opts, EnlivyObject::class);
    }

    /**
     * The bank or cash journal of one account. Takes `organization_accounting_account_id`, `date_from` and
     * `date_to`.
     *
     * @param array{
     *     organization_accounting_account_id: string,
     *     date_from: string,
     *     date_to: string,
     *     locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro',
     *     cursor?: string,
     *     limit?: int,
     *     organization_id?: string|null,
     * } $params
     */
    public function moneyJournal(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/money-journal'), $params, $opts, EnlivyObject::class);
    }

    /**
     * What customers and suppliers owe on a day, aged. Takes `on`, `date_from`, `control_of`,
     * `organization_accounting_account_id`, `source_currency`, `only_open` and `age_buckets`.
     *
     * @param array{
     *     on: string,
     *     date_from?: string,
     *     control_of?: 'customers'|'suppliers',
     *     organization_accounting_account_id?: string,
     *     source_currency?: string,
     *     only_open?: bool,
     *     age_buckets?: array<int>,
     *     locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro',
     *     cursor?: string,
     *     limit?: int,
     *     organization_id?: string|null,
     * } $params
     */
    public function partnerBalances(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/partner-balances'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Takes `organization_user_id`, `date_from`, `date_to`, `source_currency` and `age_buckets`.
     *
     * @param array{
     *     organization_user_id: string,
     *     date_from: string,
     *     date_to: string,
     *     source_currency?: string,
     *     age_buckets?: array<int>,
     *     locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro',
     *     cursor?: string,
     *     limit?: int,
     *     organization_id?: string|null,
     * } $params
     */
    public function partnerStatement(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/partner-statement'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Takes `organization_accounting_fiscal_year_id` and `on`.
     *
     * @param array{
     *     organization_accounting_fiscal_year_id: string,
     *     on?: string,
     *     locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro',
     *     organization_id?: string|null,
     * } $params
     */
    public function inventoryRegister(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/inventory-register'), $params, $opts, EnlivyObject::class);
    }

    /**
     * The annual statements. Takes `organization_accounting_fiscal_year_id`.
     *
     * @param array{
     *     organization_accounting_fiscal_year_id: string,
     *     locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro',
     *     organization_id?: string|null,
     * } $params
     */
    public function financialStatements(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/financial-statements'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Takes `organization_asset_type_id`, `organization_asset_place_id`, `date_from` and `date_to`.
     *
     * @param array{
     *     organization_asset_type_id: string,
     *     date_from: string,
     *     date_to: string,
     *     organization_asset_place_id?: string,
     *     locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro',
     *     organization_id?: string|null,
     * } $params
     */
    public function goodsCard(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/goods-card'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Takes `organization_asset_place_id`, `date_from` and `date_to`.
     *
     * @param array{
     *     date_from: string,
     *     date_to: string,
     *     organization_asset_place_id?: string,
     *     locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro',
     *     organization_id?: string|null,
     * } $params
     */
    public function goodsBalance(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/goods-balance'), $params, $opts, EnlivyObject::class);
    }
}
