<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Accounting;

use Enlivy\Collection;
use Enlivy\Organization\AccountingBookFile;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasDownload;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRecordRestore;
use Enlivy\Util\RequestOptions;

/**
 * Documents of the books as files: temporary ones until they expire, and the books an organization keeps.
 *
 * @phpstan-type ParameterFields array{
 *     date_from?: string|null,
 *     date_to?: string,
 *     on?: string|null,
 *     organization_accounting_fiscal_year_id?: string,
 *     organization_accounting_account_id?: string|null,
 *     organization_user_id?: string|null,
 *     organization_asset_type_id?: string,
 *     organization_tax_filing_period_id?: string,
 *     organization_asset_place_id?: string|null,
 *     organization_accounting_journal_id?: string|null,
 *     organization_accounting_account_ids?: array<string>|null,
 *     level?: 'synthetic'|'analytic'|'partner'|\Enlivy\Enums\Accounting\TrialBalanceLevels|null,
 *     form?: 'four_equalities'|'five_equalities'|\Enlivy\Enums\Accounting\TrialBalanceForms|null,
 *     source_currency?: string|null,
 *     control_of?: 'customers'|'suppliers'|null,
 *     only_open?: bool|null,
 *     age_buckets?: array<int>|null,
 * }
 * @method AccountingBookFile restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class AccountingBookFileService extends AbstractService
{
    use HasEventTrails;
    /** @use HasDownload<array{organization_id?: string|null}> */
    use HasDownload;
    use HasRecordRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'accounting/book-files';
    protected const ?string RESOURCE_CLASS = AccountingBookFile::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_accounting_fiscal_year',
        'created_by_user',
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'book_document_kind',
        'format',
        'status',
        'retention',
        'origin',
        'is_standing',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     deleted?: -1|0|1,
     *     book_document_kind?: value-of<\Enlivy\Enums\Accounting\BookDocumentKinds>
     *         |\Enlivy\Enums\Accounting\BookDocumentKinds,
     *     format?: 'pdf'|'csv'|\Enlivy\Enums\Accounting\BookFileFormats,
     *     status?: 'pending'|'cooldown'|'progressing'|'completed'|'error'|\Enlivy\Enums\DataExport\Statuses,
     *     retention?: 'temporary'|'kept'|\Enlivy\Enums\Accounting\BookFileRetentions,
     *     origin?: 'rendered'|'uploaded'|\Enlivy\Enums\Accounting\BookFileOrigins,
     *     is_standing?: bool,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<AccountingBookFile>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingBookFile> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AccountingBookFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingBookFile */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * The file is made in the background: read it again until its status says it is ready, then `download()`.
     * A document whose kept book stands answers that book.
     *
     * @param array{
     *     book_document_kind: value-of<\Enlivy\Enums\Accounting\BookDocumentKinds>
     *         |\Enlivy\Enums\Accounting\BookDocumentKinds,
     *     parameters: ParameterFields,
     *     format: 'pdf'|'csv'|\Enlivy\Enums\Accounting\BookFileFormats,
     *     locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro'|null,
     *     retention?: 'temporary'|'kept'|\Enlivy\Enums\Accounting\BookFileRetentions|null,
     *     disposition_number?: string|null,
     *     disposition_date?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `parameters.date_from` and `parameters.date_to` are required when `book_document_kind` is `journal`,
     *   `general_ledger`, `account_statement`, `trial_balance`, `partner_statement`, `money_journal`, `goods_card` or
     *   `goods_balance`
     * - `parameters.on` is required when `book_document_kind` is `partner_balances`
     * - `parameters.organization_accounting_fiscal_year_id` is required when `book_document_kind` is
     *   `inventory_register` or `financial_statements`
     * - `parameters.organization_accounting_account_id` is required when `book_document_kind` is `account_statement`
     *   or `money_journal`
     * - `parameters.organization_user_id` is required when `book_document_kind` is `partner_statement`
     * - `parameters.organization_asset_type_id` is required when `book_document_kind` is `goods_card`
     * - `parameters.organization_tax_filing_period_id` is required when `book_document_kind` is `sales_journal` or
     *   `purchase_journal`
     * - `parameters.organization_asset_place_id` is taken for `goods_card` and `goods_balance`
     * - `parameters.organization_accounting_journal_id` is taken for journal
     * - `parameters.organization_accounting_account_ids` is taken for `general_ledger`
     * - `parameters.level` is taken for `trial_balance`, and for `general_ledger` without partner
     * - `parameters.form` is taken for `trial_balance`
     * - `parameters.source_currency` is taken for `account_statement`, `partner_balances` and `partner_statement`
     * - `parameters.control_of` and `parameters.only_open` are taken for `partner_balances`
     * - `parameters.age_buckets` is taken for `partner_balances` and `partner_statement`
     */
    public function create(array $params, ?RequestOptions $opts = null): AccountingBookFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingBookFile */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * Keep the signed copy of a document. The file is sent to a link of `misc->createUploadLink()` first and named
     * by `source_file_name`.
     *
     * @param array{
     *     book_document_kind: value-of<\Enlivy\Enums\Accounting\BookDocumentKinds>
     *         |\Enlivy\Enums\Accounting\BookDocumentKinds,
     *     parameters: ParameterFields,
     *     source_file_name: string,
     *     signed_by_name: string,
     *     signed_by_capacity: string,
     *     signed_on: string,
     *     signature_kind: 'handwritten_scan'|'electronic'|\Enlivy\Enums\Accounting\BookFileSignatureKinds,
     *     format: 'pdf'|'csv'|\Enlivy\Enums\Accounting\BookFileFormats,
     *     locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro'|null,
     *     confirmed_same_listing?: bool|null,
     *     signed_copy_of_organization_accounting_book_file_id?: string|null,
     *     retention?: 'temporary'|'kept'|\Enlivy\Enums\Accounting\BookFileRetentions|null,
     *     disposition_number?: string|null,
     *     disposition_date?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `parameters.date_from` and `parameters.date_to` are required when `book_document_kind` is `journal`,
     *   `general_ledger`, `account_statement`, `trial_balance`, `partner_statement`, `money_journal`, `goods_card` or
     *   `goods_balance`
     * - `parameters.on` is required when `book_document_kind` is `partner_balances`
     * - `parameters.organization_accounting_fiscal_year_id` is required when `book_document_kind` is
     *   `inventory_register` or `financial_statements`
     * - `parameters.organization_accounting_account_id` is required when `book_document_kind` is `account_statement`
     *   or `money_journal`
     * - `parameters.organization_user_id` is required when `book_document_kind` is `partner_statement`
     * - `parameters.organization_asset_type_id` is required when `book_document_kind` is `goods_card`
     * - `parameters.organization_tax_filing_period_id` is required when `book_document_kind` is `sales_journal` or
     *   `purchase_journal`
     * - `parameters.organization_asset_place_id` is taken for `goods_card` and `goods_balance`
     * - `parameters.organization_accounting_journal_id` is taken for journal
     * - `parameters.organization_accounting_account_ids` is taken for `general_ledger`
     * - `parameters.level` is taken for `trial_balance`, and for `general_ledger` without partner
     * - `parameters.form` is taken for `trial_balance`
     * - `parameters.source_currency` is taken for `account_statement`, `partner_balances` and `partner_statement`
     * - `parameters.control_of` and `parameters.only_open` are taken for `partner_balances`
     * - `parameters.age_buckets` is taken for `partner_balances` and `partner_statement`
     */
    public function createSignedCopy(array $params, ?RequestOptions $opts = null): AccountingBookFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingBookFile */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/signed-copies'), $params, $opts);
    }

    /**
     * Takes `deletion_reason` and `deletion_note`.
     *
     * @param array{
     *     deletion_reason: 'file_missing'|'file_damaged'|'wrong_copy'|'other'
     *         |\Enlivy\Enums\Accounting\BookFileDeletionReasons,
     *     deletion_note?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function delete(string $id, array $params, ?RequestOptions $opts = null): AccountingBookFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingBookFile */
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }
}
