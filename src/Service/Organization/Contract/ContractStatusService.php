<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Contract;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\ContractStatus;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasReorder;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type ReorderFields array{
 *     organization_contract_status_ids: array<string>,
 *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
 *     organization_id?: string|null,
 * }
 */
class ContractStatusService extends AbstractService
{
    use HasRestore;
    /** @use HasReorder<ContractStatus, ReorderFields> */
    use HasReorder;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'contract-statuses';
    protected const ?string RESOURCE_CLASS = ContractStatus::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'title',
        'description',
    ];

    /**
     * @param array{
     *     title?: string,
     *     description?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<ContractStatus>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<ContractStatus> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): ContractStatus
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ContractStatus */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     title_lang_map: array<string, mixed>,
     *     description_lang_map: array<string, mixed>,
     *     contract_state: 'draft'|'action_required'|'accepted'|'breach'|'terminated'|\Enlivy\Enums\Contract\States,
     *     direction: 'inbound'|'outbound'|'any',
     *     action_required_type?: 'parties_signatures_required'|\Enlivy\Enums\Contract\StateActionRequiredTypes|null,
     *     action_success_advance_to_organization_contract_status_id?: string|null,
     *     order?: int|null,
     *     rgba_color_code?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(array $params, ?RequestOptions $opts = null): ContractStatus
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ContractStatus */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     title_lang_map?: array<string, mixed>,
     *     description_lang_map?: array<string, mixed>,
     *     contract_state?: 'draft'|'action_required'|'accepted'|'breach'|'terminated'|\Enlivy\Enums\Contract\States,
     *     action_required_type?: 'parties_signatures_required'|\Enlivy\Enums\Contract\StateActionRequiredTypes|null,
     *     action_success_advance_to_organization_contract_status_id?: string|null,
     *     direction?: 'inbound'|'outbound'|'any',
     *     order?: int|null,
     *     rgba_color_code?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): ContractStatus
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ContractStatus */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
