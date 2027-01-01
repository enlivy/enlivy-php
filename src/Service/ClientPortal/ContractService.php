<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\Organization\Contract;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Util\RequestOptions;

class ContractService extends AbstractPortalService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = Contract::class;

    public const array AVAILABLE_INCLUDES = [
        'sender_user',
        'receiver_user',
        'file',
        'contract_status',
        'contract_chapters',
        'contract_parties',
        'contract_prefix',
        'abilities',
    ];

    public const array AVAILABLE_FILTERS = [
        'locale',
        'direction',
        'organization_sender_user_id',
        'organization_receiver_user_id',
        'category',
        'source',
        'organization_contract_status_id',
        'parent_organization_contract_id',
        'awaiting_signature',
        'awaiting_my_signature',
        'awaiting_others_signature',
        'issued_at_from',
        'issued_at_to',
        'ends_at_from',
        'ends_at_to',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     locale?: string,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     category?: 'core'|'amendment'|'addenda'|'supplement'|\Enlivy\Enums\Contract\Categories,
     *     source?: 'uploaded'|'internal'|\Enlivy\Enums\Contract\Sources,
     *     organization_contract_status_id?: string,
     *     parent_organization_contract_id?: string,
     *     awaiting_signature?: bool,
     *     awaiting_my_signature?: bool,
     *     awaiting_others_signature?: bool,
     *     issued_at_from?: string,
     *     issued_at_to?: string,
     *     ends_at_from?: string,
     *     ends_at_to?: string,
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
     * - send both ends of a range, or neither: one alone is refused. They are `issued_at_from` and `issued_at_to`,
     *   `created_at_from` and `created_at_to`, `updated_at_from` and `updated_at_to`
     * @return Collection<Contract>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params);
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Contract> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'contracts'), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Contract
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Contract */
        return $this->request('GET', $this->portalPath($orgId, "contracts/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function download(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->portalPath($orgId, "contracts/{$this->segment($id)}/download"), $params, $opts);
    }
}
