<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Helpdesk;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\HelpdeskProactiveMessage;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRecordRestore;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type ConditionFields array{
 *     type: 'page_visited'|'time_on_page'|'pages_visited_all'|'pages_visited_any'|'total_page_views'
 *         |\Enlivy\Enums\Helpdesk\ProactiveMessageConditionTypes,
 *     match_mode?: 'exact'|'contains'|'starts_with'|'regex'|\Enlivy\Enums\Helpdesk\ProactiveMessageMatchModes|null,
 *     url_pattern?: string,
 *     url_patterns?: array<string>,
 *     min_visits?: int|null,
 *     min_seconds?: int|null,
 *     min_views?: int|null,
 * }
 * @method HelpdeskProactiveMessage restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class HelpdeskProactiveMessageService extends AbstractService
{
    use HasRecordRestore;
    use HasIncludes;
    use HasFilters;
    protected const string RESOURCE = 'helpdesk/proactive-messages';
    protected const ?string RESOURCE_CLASS = HelpdeskProactiveMessage::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'inbox',
        'sender_teammate',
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
     * @return Collection<HelpdeskProactiveMessage>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<HelpdeskProactiveMessage> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): HelpdeskProactiveMessage
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskProactiveMessage */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     name: string,
     *     message_lang_map: array<string, mixed>,
     *     organization_helpdesk_inbox_id?: string|null,
     *     sender_organization_helpdesk_teammate_id?: string|null,
     *     conditions?: array<ConditionFields>|null,
     *     delay_seconds?: int,
     *     cooldown_hours?: int,
     *     is_active?: bool,
     *     is_online_required?: bool,
     *     is_identity_required?: bool,
     *     is_business_hours_only?: bool,
     *     order?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `conditions.*.url_pattern` is required when `type` is `page_visited` or `time_on_page`
     * - `conditions.*.url_patterns` is required when `type` is `pages_visited_all` or `pages_visited_any`
     */
    public function create(array $params, ?RequestOptions $opts = null): HelpdeskProactiveMessage
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskProactiveMessage */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     name?: string,
     *     message_lang_map?: array<string, mixed>,
     *     organization_helpdesk_inbox_id?: string|null,
     *     sender_organization_helpdesk_teammate_id?: string|null,
     *     conditions?: array<ConditionFields>|null,
     *     delay_seconds?: int,
     *     cooldown_hours?: int,
     *     is_active?: bool,
     *     is_online_required?: bool,
     *     is_identity_required?: bool,
     *     is_business_hours_only?: bool,
     *     order?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `conditions`: what you send takes the place of every stored row, so send them all
     * In some cases:
     * - `conditions.*.url_pattern` is required when `type` is `page_visited` or `time_on_page`
     * - `conditions.*.url_patterns` is required when `type` is `pages_visited_all` or `pages_visited_any`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): HelpdeskProactiveMessage
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var HelpdeskProactiveMessage */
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
