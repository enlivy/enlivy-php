<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Accounting;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\AccountingEntry;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * A proposed entry can still change; a posted one is fixed when its period closes, and is corrected by
 * `reverse()`.
 *
 * @phpstan-type LineFields array{
 *     organization_accounting_account_id: string,
 *     side: 'debit'|'credit'|\Enlivy\Enums\Accounting\EntrySides,
 *     amount: int|float|string,
 *     source_amount?: int|float|string|null,
 *     open_item_organization_accounting_entry_id?: string|null,
 *     source_currency?: string|null,
 *     applied_exchange_rate?: int|float|string|null,
 *     applied_exchange_rate_provider?: 'ecb'|'bnr'|'nbp'|'cnb'|'mnb'|'riksbank'|'dn'
 *         |\Enlivy\Enums\CurrencyExchangeRateProviders|null,
 *     applied_exchange_rate_effective_date?: string|null,
 *     partner_organization_user_id?: string|null,
 *     organization_project_id?: string|null,
 *     due_date?: string|null,
 *     description?: string|null,
 *     article?: int,
 *     organization_tax_event_id?: string|null,
 * }
 */
class AccountingEntryService extends AbstractService
{
    use HasEventTrails;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'accounting/entries';
    protected const ?string RESOURCE_CLASS = AccountingEntry::class;

    public const array AVAILABLE_INCLUDES = [
        'organization_accounting_journal',
        'organization_accounting_period',
        'lines',
        'reverses_organization_accounting_entry',
        'reversed_by_organization_accounting_entry',
    ];

    public const array AVAILABLE_FILTERS = [
        'status',
        'origin',
        'closing_kind',
        'document_number',
        'organization_accounting_journal_id',
        'organization_accounting_period_id',
        'organization_accounting_account_id',
        'entry_date_from',
        'entry_date_to',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     status?: 'proposed'|'posted'|\Enlivy\Enums\Accounting\EntryStatuses,
     *     origin?: 'manual'|'rule'|'run'|\Enlivy\Enums\Accounting\EntryOrigins,
     *     closing_kind?: 'retained_earnings'|'depreciation'|'spread_release'|'low_value_items'|'vat'
     *         |'vat_credit_applied'|'vat_rounding'|'revaluation'|'profit_tax'|'revenue_tax'|'profit_or_loss'
     *         |\Enlivy\Enums\Accounting\ClosingKinds,
     *     document_number?: string,
     *     organization_accounting_journal_id?: string,
     *     organization_accounting_period_id?: string,
     *     organization_accounting_account_id?: string,
     *     entry_date_from?: string,
     *     entry_date_to?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<AccountingEntry>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingEntry> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AccountingEntry
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingEntry */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * `post` posts it in the same call. Send an idempotency key in the request options to retry safely.
     *
     * @param array{
     *     organization_accounting_journal_id: string,
     *     entry_date: string,
     *     lines: array<LineFields>,
     *     document_kind?: 'invoice'|'credit_note'|'receipt'|'bank_transaction'|'cash_transaction'|'payslip'
     *         |'accounting_note'|'asset_movement'|'cash_register_z_report'|'other'
     *         |\Enlivy\Enums\Accounting\DocumentKinds|null,
     *     document_number?: string|null,
     *     document_date?: string|null,
     *     description?: string|null,
     *     post?: bool,
     *     source_type?: 'invoice'|'receipt'|'bank_transaction'|'bank_transaction_connection'|'payslip'|'asset_movement'
     *         |'cash_register_z_report'|null,
     *     source_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `lines.*.partner_organization_user_id` is required for a line on a customers or suppliers account
     * - `source_type` and `source_id` are sent together
     */
    public function create(array $params, ?RequestOptions $opts = null): AccountingEntry
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingEntry */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * The lines sent replace the lines stored.
     *
     * @param array{
     *     organization_accounting_journal_id?: string,
     *     entry_date?: string,
     *     document_kind?: 'invoice'|'credit_note'|'receipt'|'bank_transaction'|'cash_transaction'|'payslip'
     *         |'accounting_note'|'asset_movement'|'cash_register_z_report'|'other'
     *         |\Enlivy\Enums\Accounting\DocumentKinds|null,
     *     document_number?: string|null,
     *     document_date?: string|null,
     *     description?: string|null,
     *     lines?: array<LineFields>,
     *     source_type?: 'invoice'|'receipt'|'bank_transaction'|'bank_transaction_connection'|'payslip'|'asset_movement'
     *         |'cash_register_z_report'|null,
     *     source_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `lines`: what you send takes the place of every stored row, so send them all
     * In some cases:
     * - `lines.*.partner_organization_user_id` is required for a line on a customers or suppliers account
     * - `source_type` and `source_id` are sent together
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): AccountingEntry
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingEntry */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function post(string $id, array $params = [], ?RequestOptions $opts = null): AccountingEntry
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingEntry */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/post"), $params, $opts);
    }

    /**
     * Take a posted entry back to proposed, while its period is open.
     *
     * @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params
     */
    public function unpost(string $id, array $params = [], ?RequestOptions $opts = null): AccountingEntry
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingEntry */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/unpost"), $params, $opts);
    }

    /**
     * Answers the reversal, a new entry. `reason` is required.
     *
     * @param array{
     *     reason: string,
     *     entry_date?: string|null,
     *     description?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function reverse(string $id, array $params, ?RequestOptions $opts = null): AccountingEntry
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingEntry */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/reverse"), $params, $opts);
    }
}
