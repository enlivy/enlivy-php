<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Receipt;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Receipt;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasDownload;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasTagging;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class ReceiptService extends AbstractService
{
    use HasRestore;
    use HasTagging;
    /** @use HasDownload<array{organization_id?: string|null}> */
    use HasDownload;
    use HasEventTrails;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'receipts';
    protected const ?string RESOURCE_CLASS = Receipt::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'invoice',
        'receipt_prefix',
        'bank_account',
        'sender_user',
        'receiver_user',
        'deleted_by_user',
        'tag_ids',
        'taxes',
        'contract',
        'bank_transactions',
        'books',
        'bank_transactions.connection_entities',
    ];

    public const array LIST_INCLUDES = [
        'organization',
        'invoice',
        'receipt_prefix',
        'bank_account',
        'sender_user',
        'receiver_user',
        'deleted_by_user',
        'tag_ids',
        'taxes',
        'contract',
    ];

    public const array AVAILABLE_FILTERS = [
        'bank_account_id',
        'currency',
        'direction',
        'has_receiver_user',
        'has_sender_user',
        'organization_invoice_id',
        'organization_receiver_user_id',
        'organization_sender_user_id',
        'organization_user_id',
        'status',
        'total',
        'paid_at_from',
        'paid_at_to',
        'issued_at_from',
        'issued_at_to',
        'due_at_from',
        'due_at_to',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     tag_ids?: string|array<string>,
     *     paid_at_from?: string,
     *     paid_at_to?: string,
     *     issued_at_from?: string,
     *     issued_at_to?: string,
     *     due_at_from?: string,
     *     due_at_to?: string,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     status?: 'approval_required'|'draft'|'scheduled'|'pending'|'sent_email'|'sent_physical'|'payment_partial'
     *         |'paid'|'solved'|'overdue'|'cancelled'|\Enlivy\Enums\Invoice\Statuses,
     *     currency?: string,
     *     organization_user_id?: string,
     *     has_sender_user?: bool,
     *     has_receiver_user?: bool,
     *     q_in?: string|array<string>,
     *     q?: string,
     *     bank_account_id?: string|array<string>,
     *     organization_invoice_id?: array<string>,
     *     total?: int|float|string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::LIST_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both ends of a range, or neither: one alone is refused. They are `paid_at_from` and `paid_at_to`,
     *   `issued_at_from` and `issued_at_to`, `due_at_from` and `due_at_to`, `created_at_from` and `created_at_to`,
     *   `updated_at_from` and `updated_at_to`
     * @return Collection<Receipt>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Receipt> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Receipt
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Receipt */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_bank_account_id: string,
     *     currency: string,
     *     sub_total: int|float|string,
     *     total: int|float|string,
     *     is_tax_charged: bool,
     *     organization_sender_user_id?: string|null,
     *     organization_receiver_user_id?: string|null,
     *     organization_invoice_id?: string|null,
     *     organization_contract_id?: string|null,
     *     receipt_number?: string,
     *     organization_receipt_prefix_id?: string|null,
     *     tax_total?: int|float|string|null,
     *     discount?: int|float|string|null,
     *     status?: 'approval_required'|'draft'|'scheduled'|'pending'|'sent_email'|'sent_physical'|'payment_partial'
     *         |'paid'|'solved'|'overdue'|'cancelled'|\Enlivy\Enums\Invoice\Statuses,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     is_reverse?: bool|null,
     *     issued_at?: string|null,
     *     due_at?: string|null,
     *     paid_at?: string|null,
     *     source_file_name?: string,
     *     taxes?: array<array{
     *         organization_tax_class_id: string,
     *         organization_tax_rate_id?: string|null,
     *         amount?: int|float|string,
     *     }>,
     *     file?: \CURLFile|\CURLStringFile,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `organization_receipt_prefix_id`: the series the number comes from. The number is given at once, whatever the
     *   status
     * In some cases:
     * - `organization_receiver_user_id` is required when `direction` is `outbound`
     * - `receipt_number` is required without `organization_receipt_prefix_id`
     * - `organization_receipt_prefix_id` is required without `receipt_number`, and refused with `receipt_number`
     * - `currency` is the currency of `organization_bank_account_id` when that account is cash
     * - `issued_at` is at most tomorrow unless the status is scheduled
     * - `source_file_name` is refused with `file`
     */
    public function create(array $params, ?RequestOptions $opts = null): Receipt
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Receipt */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     organization_bank_account_id?: string|null,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     organization_invoice_id?: string|null,
     *     organization_contract_id?: string|null,
     *     receipt_number?: string,
     *     organization_receipt_prefix_id?: string|null,
     *     currency?: string,
     *     sub_total?: int|float|string,
     *     tax_total?: int|float|string|null,
     *     discount?: int|float|string|null,
     *     total?: int|float|string,
     *     status?: 'approval_required'|'draft'|'scheduled'|'pending'|'sent_email'|'sent_physical'|'payment_partial'
     *         |'paid'|'solved'|'overdue'|'cancelled'|\Enlivy\Enums\Invoice\Statuses,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     is_reverse?: bool|null,
     *     issued_at?: string|null,
     *     due_at?: string|null,
     *     paid_at?: string|null,
     *     is_tax_charged?: bool,
     *     source_file_name?: string,
     *     taxes?: array<array{
     *         id?: string,
     *         _deleted?: bool,
     *         organization_tax_class_id?: string,
     *         organization_tax_rate_id?: string|null,
     *         amount?: int|float|string,
     *     }>,
     *     file?: \CURLFile|\CURLStringFile,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `organization_receipt_prefix_id`: each time you send it, the receipt takes the next number of that series.
     *   Leave it out to keep the number
     * Rows already stored:
     * - `taxes`: a row with the `id` of a stored one changes it, one without `id` is added beside the stored ones, and
     *   one with `id` and `_deleted` is removed. What you leave out stays
     * In some cases:
     * - `organization_sender_user_id` is required when the direction becomes inbound and the receipt has no sender
     * - `organization_receiver_user_id` is required when the direction becomes outbound and the receipt has no
     *   receiver
     * - `taxes.*.id` is required when `_deleted` is `true`
     * - `organization_receipt_prefix_id` is refused with `receipt_number`
     * - `currency` is the currency of `organization_bank_account_id` when that account is cash
     * - `issued_at` is at most tomorrow unless the status is scheduled
     * - `source_file_name` is refused with `file`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): Receipt
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Receipt */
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
     * The receipt as a PDF. Distinct from `download()`, which serves the stored document.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function pdf(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/pdf"), $params, $opts);
    }
}
