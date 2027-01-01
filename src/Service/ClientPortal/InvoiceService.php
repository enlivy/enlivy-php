<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Invoice;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Util\RequestOptions;

class InvoiceService extends AbstractPortalService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = Invoice::class;

    public const array AVAILABLE_INCLUDES = [
        'bank_account',
        'invoice_prefix',
        'line_items',
        'sender_user',
        'receiver_user',
        'receiver_user_address',
        'receipts',
        'contract',
        'charge_logs',
        'latest_charge_log',
    ];

    public const array AVAILABLE_FILTERS = [
        'bank_account_id',
        'paid_at_from',
        'paid_at_to',
        'paid_within_last_days',
        'issued_at_from',
        'issued_at_to',
        'issued_within_last_days',
        'due_at_from',
        'due_at_to',
        'direction',
        'organization_sender_user_id',
        'organization_receiver_user_id',
        'is_downloadable',
        'is_tax_charged',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
        'status',
        'status_group',
        'type',
        'currency',
        'total',
        'total_from',
        'total_to',
        'source',
        'product_ids',
        'network_exchange',
        'tax_total_source',
        'peppol_exchange_push_option',
        'peppol_exchange_pushed',
        'is_api_charge',
        'api_charged_organization_id',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     bank_account_id?: string,
     *     ids?: string|array<string>,
     *     tag_ids?: string|array<string>,
     *     paid_at_from?: string,
     *     paid_at_to?: string,
     *     paid_within_last_days?: int,
     *     issued_at_from?: string,
     *     issued_at_to?: string,
     *     issued_within_last_days?: int,
     *     due_at_from?: string,
     *     due_at_to?: string,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     is_downloadable?: bool,
     *     is_tax_charged?: bool,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     status_group?: 'issued'|'unpaid'|'settled'|\Enlivy\Enums\Invoice\StatusGroups|array<'issued'|'unpaid'
     *         |'settled'|\Enlivy\Enums\Invoice\StatusGroups>,
     *     type?: 'standard'|'reversal'|'proforma'|'advance'|\Enlivy\Enums\Invoice\Types|array<'standard'|'reversal'
     *         |'proforma'|'advance'|\Enlivy\Enums\Invoice\Types>,
     *     currency?: string,
     *     source?: 'internal'|'external',
     *     product_ids?: string|array<string>,
     *     network_exchange?: 'not_available'|'available'|'available_scheduled'|'not_exchanged'
     *         |'not_exchanged_and_not_scheduled'|'exchanged',
     *     tax_total_source?: 'determined'|'stated'|\Enlivy\Enums\Tax\DocumentTaxSources,
     *     peppol_exchange_push_option?: string,
     *     peppol_exchange_pushed?: string,
     *     is_api_charge?: bool,
     *     api_charged_organization_id?: string,
     *     q?: string,
     *     status?: 'approval_required'|'draft'|'scheduled'|'pending'|'sent_email'|'sent_physical'|'payment_partial'
     *         |'paid'|'solved'|'overdue'|'cancelled'|\Enlivy\Enums\Invoice\Statuses,
     *     total?: int|float|string,
     *     total_from?: int|float|string,
     *     total_to?: int|float|string,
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
     * @return Collection<Invoice>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params);
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Invoice> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'invoices'), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Invoice
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Invoice */
        return $this->request('GET', $this->portalPath($orgId, "invoices/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     locale?: string,
     *     type?: 'pdf'|'at_gov_xml'|'at_nat_xml'|'es_xml'|'nl_xml'|'it_xml'|'ro_xml'|'peppol'|'cii'|'de_xml'
     *         |'de_cii_xml'|'facturx'|\Enlivy\Enums\Invoice\DownloadTypes,
     *     organization_id?: string|null,
     * } $params
     */
    public function download(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->portalPath($orgId, "invoices/{$this->segment($id)}/download"), $params, $opts);
    }

    /**
     * Charge the invoice off-session against a stored payment method.
     *
     * A charge that does not go through throws an `ApiException`: a 402 when it failed or the customer has to
     * confirm it, a 409 when the invoice is paid or being charged already. The outcome is in
     * `getBody()['meta']['charge_result']`: `status`, `error_code`, `error_message` and `next_action_url`.
     * When the customer has to confirm it, `getBody()['meta']['payment']` holds what Stripe.js needs: `client_secret`,
     * `stripe_publishable_key`, `stripe_account_id`, `amount` and `currency`, or null when it cannot be confirmed there.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function charge(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->portalPath($orgId, "invoices/{$this->segment($id)}/charge"), $params, $opts);
    }
}
