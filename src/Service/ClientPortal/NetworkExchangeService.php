<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\Organization\InvoiceNetworkExchange;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class NetworkExchangeService extends AbstractPortalService
{
    use HasFilters;
    use HasIncludes;

    protected const ?string RESOURCE_CLASS = InvoiceNetworkExchange::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'parsed_data',
        'invoice',
        'tag_ids',
    ];

    public const array AVAILABLE_FILTERS = [
        'response',
        'resolution',
        'organization_invoice_id',
        'direction',
        'invoice_state',
        'status',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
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
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     response?: 'objected'|\Enlivy\Enums\NetworkExchange\Responses,
     *     resolution?: 'corrected'|'resolved'|'open',
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     organization_id?: string|null,
     * } $params
     * @return Collection<InvoiceNetworkExchange>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<InvoiceNetworkExchange> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'network-exchanges'), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): InvoiceNetworkExchange
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var InvoiceNetworkExchange */
        return $this->request('GET', $this->portalPath($orgId, "network-exchanges/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function download(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->portalPath($orgId, "network-exchanges/{$this->segment($id)}/download"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function downloadSignature(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->portalPath($orgId, "network-exchanges/{$this->segment($id)}/download-signature"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function downloadPdf(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->portalPath($orgId, "network-exchanges/{$this->segment($id)}/download-pdf"), $params, $opts);
    }
}
