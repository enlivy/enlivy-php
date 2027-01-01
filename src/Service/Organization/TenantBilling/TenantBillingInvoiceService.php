<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\TenantBilling;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\Organization\Invoice;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * Service for reading the organization's Enlivy-subscription invoices (tenant-billing).
 *
 * These invoices are issued by Enlivy SRL; the organization can view and download them
 * but cannot mutate them here.
 */
class TenantBillingInvoiceService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'tenant-billing/invoices';
    protected const ?string RESOURCE_CLASS = Invoice::class;

    public const array AVAILABLE_INCLUDES = [
        'receiver_user',
        'receiver_user_address',
        'line_items',
        'receipts',
        'party_locales',
        'taxes',
        'charge_logs',
        'latest_charge_log',
        'reversal_invoices',
        'parent_invoice',
    ];

    public const array AVAILABLE_FILTERS = [];

    /**
     * @param array{
     *     limit?: int,
     *     page?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<Invoice>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Invoice> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Invoice
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Invoice */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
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

        return $this->requestRaw('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/download"), $params, $opts);
    }

    /**
     * Retry collection on a subscription invoice whose charge failed. The outcome of the attempt is
     * on the response meta as `charge_result`; the returned invoice is the refreshed record.
     *
     * A charge that does not go through throws an `ApiException`: a 402 when it failed or your bank asks you to confirm
     * it, a 409 when the invoice is paid or being charged already. The outcome is in
     * `getBody()['meta']['charge_result']`, and what confirms the payment in `getBody()['meta']['payment']`.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function charge(string $id, array $params = [], ?RequestOptions $opts = null): Invoice
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Invoice */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/charge"), $params, $opts);
    }
}
