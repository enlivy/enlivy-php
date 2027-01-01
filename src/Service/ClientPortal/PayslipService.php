<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\Organization\Payslip;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class PayslipService extends AbstractPortalService
{
    use HasFilters;
    use HasIncludes;

    protected const ?string RESOURCE_CLASS = Payslip::class;

    public const array AVAILABLE_INCLUDES = [
        'lines',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_sender_user_id',
        'organization_receiver_user_id',
        'status',
        'paid_at_from',
        'paid_at_to',
        'issued_at_from',
        'issued_at_to',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     status?: 'pending'|'approval_required'|'rejected'|'approved'|'paid'|\Enlivy\Enums\Payslip\Statuses,
     *     paid_at_from?: string,
     *     paid_at_to?: string,
     *     issued_at_from?: string,
     *     issued_at_to?: string,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     q?: string,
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
     * @return Collection<Payslip>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Payslip> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'payslips'), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Payslip
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Payslip */
        return $this->request('GET', $this->portalPath($orgId, "payslips/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function download(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->portalPath($orgId, "payslips/{$this->segment($id)}/download"), $params, $opts);
    }
}
