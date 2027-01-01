<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\Organization\Receipt;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Util\RequestOptions;

class ReceiptService extends AbstractPortalService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = Receipt::class;

    public const array AVAILABLE_INCLUDES = [
        'invoice',
        'bank_account',
        'sender_user',
        'receiver_user',
        'contract',
        'bank_transactions.connection_entities',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_invoice_id',
        'bank_account_id',
        'paid_at_from',
        'paid_at_to',
        'issued_at_from',
        'issued_at_to',
        'due_at_from',
        'due_at_to',
        'direction',
        'organization_sender_user_id',
        'organization_receiver_user_id',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
        'status',
        'currency',
        'total',
        'has_sender_user',
        'has_receiver_user',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     bank_account_id?: string,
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
     *     has_sender_user?: bool,
     *     has_receiver_user?: bool,
     *     q_in?: string|array<string>,
     *     q?: string,
     *     organization_invoice_id?: array<string>,
     *     total?: int|float|string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both ends of a range, or neither: one alone is refused. They are `paid_at_from` and `paid_at_to`,
     *   `issued_at_from` and `issued_at_to`, `created_at_from` and `created_at_to`, `updated_at_from` and
     *   `updated_at_to`
     * @return Collection<Receipt>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params);
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Receipt> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'receipts'), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Receipt
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Receipt */
        return $this->request('GET', $this->portalPath($orgId, "receipts/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function download(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->portalPath($orgId, "receipts/{$this->segment($id)}/download"), $params, $opts);
    }
}
