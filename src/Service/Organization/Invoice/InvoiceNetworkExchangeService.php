<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Invoice;

use Enlivy\Collection;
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

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): InvoiceNetworkExchange
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var InvoiceNetworkExchange */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function update(string $id, array $params, ?RequestOptions $opts = null): InvoiceNetworkExchange
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var InvoiceNetworkExchange */
        return $this->request('PATCH', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): InvoiceNetworkExchange
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var InvoiceNetworkExchange */
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function restore(string $id, array $params = [], ?RequestOptions $opts = null): InvoiceNetworkExchange
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var InvoiceNetworkExchange */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/restore"), $params, $opts);
    }

    public function pull(string $institutionId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$institutionId}/pull"), $params, $opts);
    }

    public function download(string $id, array $params = [], ?RequestOptions $opts = null): string
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/download"), $params, $opts);
    }

    public function downloadPdf(string $id, array $params = [], ?RequestOptions $opts = null): string
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/download-pdf"), $params, $opts);
    }

    public function downloadSignature(string $id, array $params = [], ?RequestOptions $opts = null): string
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/download-signature"), $params, $opts);
    }

    public function information(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/information"), $params, $opts);
    }

    public function taxMapping(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/tax-mapping"), $params, $opts);
    }

    /**
     * Answer a received e-invoice through its network: `response`, `response_reason` and `response_note`. An
     * objection sent to ANAF cannot be withdrawn. Read `status` on the answer: the network may have refused it.
     */
    public function respond(string $id, array $params, ?RequestOptions $opts = null): InvoiceNetworkExchange
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var InvoiceNetworkExchange */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/responses"), $params, $opts);
    }

    /**
     * Close an open objection that was settled outside the network.
     */
    public function resolve(string $id, array $params = [], ?RequestOptions $opts = null): InvoiceNetworkExchange
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var InvoiceNetworkExchange */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/resolve"), $params, $opts);
    }
}
