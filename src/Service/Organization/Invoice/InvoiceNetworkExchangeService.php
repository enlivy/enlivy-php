<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Invoice;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\EnlivyObject;
use Enlivy\Organization\InvoiceNetworkExchange;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasTagging;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class InvoiceNetworkExchangeService extends AbstractService
{
    use HasTagging;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'invoices/network-exchanges';
    protected const ?string RESOURCE_CLASS = InvoiceNetworkExchange::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'parsed_data',
        'tax_mapping',
        'recording_suggestions',
        'invoice',
        'tag_ids',
    ];

    // tax_mapping and recording_suggestions are worked out for one exchange at a time
    public const array LIST_INCLUDES = [
        'organization',
        'parsed_data',
        'invoice',
        'tag_ids',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_invoice_id',
        'organization_user_id',
        'direction',
        'invoice_state',
        'status',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
        'kind',
        'response',
        'resolution',
    ];

    /**
     * @param array{
     *     organization_invoice_id?: string,
     *     ids?: string|array<string>,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     invoice_state?: 'any'|'attached'|'unattached',
     *     status?: 'pending'|'change_required'|'processing'|'rejected'|'rejected_at_exchange'|'failed'
     *         |'failed_credentials_expired'|'success'|'success_pending_archive'|'success_in_exchange_queue'
     *         |\Enlivy\Enums\NetworkExchange\Statuses,
     *     organization_user_id?: string,
     *     kind?: 'document'|'response'|\Enlivy\Enums\NetworkExchange\Kinds,
     *     response?: 'objected'|\Enlivy\Enums\NetworkExchange\Responses,
     *     resolution?: 'corrected'|'resolved'|'open',
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::LIST_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both ends of a range, or neither: one alone is refused. They are `created_at_from` and `created_at_to`,
     *   `updated_at_from` and `updated_at_to`
     * @return Collection<InvoiceNetworkExchange>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<InvoiceNetworkExchange> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): InvoiceNetworkExchange
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var InvoiceNetworkExchange */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_invoice_id?: string|null,
     *     include?: string|array<value-of<self::LIST_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): InvoiceNetworkExchange
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var InvoiceNetworkExchange */
        return $this->request('PATCH', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function restore(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/restore"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{date_from: string, organization_id?: string|null} $params */
    public function pull(string $institutionId, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($institutionId)}/pull"), $params, $opts, EnlivyObject::class, isRepeatable: false);
    }

    /** @param array{organization_id?: string|null} $params */
    public function download(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/download"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function downloadPdf(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/download-pdf"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function downloadSignature(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/download-signature"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function information(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/information"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function taxMapping(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/tax-mapping"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Answer a received e-invoice through its network: `response`, `response_reason` and `response_note`. An
     * objection sent to ANAF cannot be withdrawn. Read `status` on the answer: the network may have refused it.
     *
     * @param array{
     *     response: 'objected'|\Enlivy\Enums\NetworkExchange\Responses,
     *     response_reason: 'not_recognized'|'references'|'legal_details'|'prices'|'quantity'|'items'|'delivery'
     *         |'payment_terms'|'other'|\Enlivy\Enums\NetworkExchange\ResponseReasons,
     *     response_note: string,
     *     include?: string|array<value-of<self::LIST_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function respond(string $id, array $params, ?RequestOptions $opts = null): InvoiceNetworkExchange
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var InvoiceNetworkExchange */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/responses"), $params, $opts);
    }

    /**
     * Close an open objection that was settled outside the network.
     *
     * @param array{include?: string|array<value-of<self::LIST_INCLUDES>>, organization_id?: string|null} $params
     */
    public function resolve(string $id, array $params = [], ?RequestOptions $opts = null): InvoiceNetworkExchange
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var InvoiceNetworkExchange */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/resolve"), $params, $opts);
    }
}
