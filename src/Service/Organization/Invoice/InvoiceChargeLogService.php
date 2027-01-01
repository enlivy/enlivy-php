<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Invoice;

use Enlivy\Collection;
use Enlivy\Organization\InvoiceChargeLog;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * Service for reading invoice charge logs (audit trail of payment-collection attempts).
 *
 * Read-only: charge logs are written by the API's charge pipeline, not by clients.
 */
class InvoiceChargeLogService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'invoices/charge-logs';
    protected const ?string RESOURCE_CLASS = InvoiceChargeLog::class;

    public const array AVAILABLE_INCLUDES = [
        'invoice',
        'payment_method',
        'initiated_by_organization_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_invoice_id',
        'status',
    ];

    /**
     * @param array{
     *     organization_invoice_id?: string,
     *     ids?: string|array<string>,
     *     status?: 'in_progress'|'succeeded'|'failed'|'requires_action'|'already_paid'
     *         |\Enlivy\Enums\Payment\ChargeStatus|array<'in_progress'|'succeeded'|'failed'|'requires_action'
     *         |'already_paid'|\Enlivy\Enums\Payment\ChargeStatus>,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<InvoiceChargeLog>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<InvoiceChargeLog> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): InvoiceChargeLog
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var InvoiceChargeLog */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }
}
