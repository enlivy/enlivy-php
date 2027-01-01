<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Helpdesk;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\HelpdeskInboundEmailRule;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRecordRestore;
use Enlivy\Util\RequestOptions;

/** @method HelpdeskInboundEmailRule restore(string $id, array $params = [], ?RequestOptions $opts = null) */
class HelpdeskInboundEmailRuleService extends AbstractService
{
    use HasRecordRestore;
    use HasIncludes;
    use HasFilters;
    protected const string RESOURCE = 'helpdesk/inbound-email-rules';
    protected const ?string RESOURCE_CLASS = HelpdeskInboundEmailRule::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'inbox',
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'is_active',
        'organization_helpdesk_inbox_id',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     deleted?: -1|0|1,
     *     is_active?: bool,
     *     organization_helpdesk_inbox_id?: string,
     *     q_in?: array<string>,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<HelpdeskInboundEmailRule>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<HelpdeskInboundEmailRule> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): HelpdeskInboundEmailRule
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskInboundEmailRule */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     name: string,
     *     organization_helpdesk_inbox_id?: string|null,
     *     from_email_address?: string|null,
     *     from_domain?: string|null,
     *     subject_contains?: string|null,
     *     to_email_address?: string|null,
     *     action?: 'route'|'discard'|'trust'|\Enlivy\Enums\Helpdesk\InboundEmailRuleActions,
     *     order?: int,
     *     is_active?: bool,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(array $params, ?RequestOptions $opts = null): HelpdeskInboundEmailRule
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskInboundEmailRule */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     name?: string,
     *     organization_helpdesk_inbox_id?: string|null,
     *     from_email_address?: string|null,
     *     from_domain?: string|null,
     *     subject_contains?: string|null,
     *     to_email_address?: string|null,
     *     action?: 'route'|'discard'|'trust'|\Enlivy\Enums\Helpdesk\InboundEmailRuleActions,
     *     order?: int,
     *     is_active?: bool,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): HelpdeskInboundEmailRule
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskInboundEmailRule */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * The desk answers a delete with a status envelope rather than the deleted row.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
