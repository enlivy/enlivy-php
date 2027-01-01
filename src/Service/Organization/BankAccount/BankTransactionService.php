<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\BankAccount;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\BankTransaction;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasImports;
use Enlivy\Service\Concern\HasResumableImports;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasTagging;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type ImportFields array{
 *     job_file: \CURLFile|\CURLStringFile,
 *     start_from_row: int,
 *     organization_bank_account_id: string,
 *     field_position_created_at: int,
 *     decimal_separator: '.'|',',
 *     type?: 'bank_account_statement_upload'|null,
 *     end_at_row?: int,
 *     field_position_hash?: int,
 *     field_position_amount?: int,
 *     field_position_amount_inbound?: int,
 *     field_position_amount_outbound?: int,
 *     field_position_title?: int,
 *     field_position_note?: int,
 *     field_position_receiver_user_id?: int,
 *     field_position_sender_user_id?: int,
 *     field_position_sender_label?: int,
 *     field_position_receiver_label?: int,
 *     update_bank_account_balance?: bool|null,
 *     date_format?: string,
 *     timezone?: string,
 *     organization_id?: string|null,
 * }
 */
class BankTransactionService extends AbstractService
{
    use HasEventTrails;
    use HasRestore;
    use HasTagging;
    /**
     * @use HasImports<ImportFields> What to send:
     * - `field_position_created_at`: the number of the column that holds the date, where the first column is 1; every
     *   other `field_position_` is counted the same way
     * In some cases:
     * - `field_position_amount` is required without `field_position_amount_inbound` and
     *   `field_position_amount_outbound`
     * - `field_position_amount_inbound` and `field_position_amount_outbound` are sent together
     */
    use HasImports;
    use HasResumableImports;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'bank-transactions';
    protected const ?string RESOURCE_CLASS = BankTransaction::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'bank_account',
        'connection_entities',
        'cost_type',
        'deleted_by_user',
        'tag_ids',
        'tax_filing_period_payments',
        'connection_entities.created_by_user',
        'connection_entities.deleted_by_user',
        'books',
        'payment_candidates',
    ];

    public const array LIST_INCLUDES = [
        'organization',
        'bank_account',
        'connection_entities',
        'cost_type',
        'deleted_by_user',
        'tag_ids',
        'tax_filing_period_payments',
        'connection_entities.created_by_user',
        'connection_entities.deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'state',
        'direction',
        'bank_account_id',
        'organization_bank_transaction_cost_type_id',
        'connection_entity_type',
        'connection_entity_id',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: array<string>,
     *     tag_ids?: string|array<string>,
     *     bank_account_id?: string,
     *     organization_bank_transaction_cost_type_id?: string|array<string>,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     state?: 'backlog'|'completed'|'unbalanced'|'trashed'|\Enlivy\Enums\BankTransaction\States,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     connection_entity_type?: 'invoice'|'receipt'|'bank_transaction'|'user'|'payslip'|'tax_filing_period'
     *         |'cash_register_z_report'|\Enlivy\Enums\BankTransaction\ConnectionTypes,
     *     connection_entity_id?: string,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::LIST_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both ends of a range, or neither: one alone is refused. They are `created_at_from` and `created_at_to`,
     *   `updated_at_from` and `updated_at_to`
     * - `connection_entity_type` and `connection_entity_id` are sent together
     * @return Collection<BankTransaction>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<BankTransaction> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): BankTransaction
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BankTransaction */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     hash: string,
     *     title: string,
     *     amount: int|float|string,
     *     currency: string,
     *     created_at?: string,
     *     organization_bank_account_id?: string,
     *     organization_sender_user_id?: string|null,
     *     organization_receiver_user_id?: string|null,
     *     sender_label?: string|null,
     *     receiver_label?: string|null,
     *     organization_bank_transaction_cost_type_id?: string|null,
     *     currency_conversion_information?: array<string, mixed>|null,
     *     note?: string|null,
     *     state?: string|null,
     *     connection_entities?: array<array{
     *         connection_entity_type?: 'invoice'|'receipt'|'bank_transaction'|'user'|'payslip'|'tax_filing_period'
     *             |'cash_register_z_report'|\Enlivy\Enums\BankTransaction\ConnectionTypes,
     *         connection_entity_id?: string,
     *         amount?: int|float|string,
     *         settled_amount?: int|float|string|null,
     *         received_amount?: int|float|string,
     *         payment_type?: 'payment'|'refund'|'advance'|'penalty'|'interest'|\Enlivy\Enums\Tax\FilingPeriodPaymentTypes,
     *     }>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `hash`: your own key for the line, such as the bank's reference, never used before on that bank account, so
     *   that the same line is not recorded twice
     * - `amount`: negative for money that leaves the account, positive for money that comes in; there is no field for
     *   the direction
     * In some cases:
     * - `organization_bank_transaction_cost_type_id` is required with `connection_entities`
     */
    public function create(array $params, ?RequestOptions $opts = null): BankTransaction
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BankTransaction */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     hash?: string,
     *     title?: string,
     *     created_at?: string,
     *     amount?: int|float|string,
     *     currency?: string,
     *     organization_sender_user_id?: string|null,
     *     organization_receiver_user_id?: string|null,
     *     sender_label?: string|null,
     *     receiver_label?: string|null,
     *     organization_bank_transaction_cost_type_id?: string|null,
     *     currency_conversion_information?: array<string, mixed>|null,
     *     note?: string|null,
     *     connection_entities?: array<array{
     *         id?: string,
     *         connection_entity_type?: 'invoice'|'receipt'|'bank_transaction'|'user'|'payslip'|'tax_filing_period'
     *             |'cash_register_z_report'|\Enlivy\Enums\BankTransaction\ConnectionTypes,
     *         connection_entity_id?: string,
     *         amount?: int|float|string,
     *         settled_amount?: int|float|string|null,
     *         received_amount?: int|float|string,
     *         payment_type?: 'payment'|'refund'|'advance'|'penalty'|'interest'|\Enlivy\Enums\Tax\FilingPeriodPaymentTypes,
     *         _deleted?: bool,
     *     }>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `connection_entities`: a row with the `id` of a stored one changes it, one without `id` is added beside the
     *   stored ones, and one with `id` and `_deleted` is removed. What you leave out stays
     * In some cases:
     * - `organization_bank_transaction_cost_type_id` is required for a new connection when the transaction has no cost
     *   type
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): BankTransaction
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BankTransaction */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * Record that this transaction paid an invoice or receipt. Without `amount` the document takes what the
     * transaction has not settled yet; without a cost type the API decides one or refuses.
     *
     * @param array{
     *     connection_entity_type: 'invoice'|'receipt',
     *     connection_entity_id: string,
     *     organization_bank_transaction_cost_type_id?: string|null,
     *     amount?: int|float|string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function recordDocumentPayment(string $id, array $params, ?RequestOptions $opts = null): BankTransaction
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var BankTransaction */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/document-payments"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
