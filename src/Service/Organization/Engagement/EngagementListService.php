<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Engagement;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\EngagementList;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRecordRestore;
use Enlivy\Util\RequestOptions;

/**
 * People chosen by rules, read each time the list is used.
 *
 * @phpstan-type RuleFields array{
 *     type: 'group'|'person'|'has'|'has_none'|'prospect'|\Enlivy\Enums\Engagement\ListRuleTypes,
 *     match?: 'all'|'any'|\Enlivy\Enums\Engagement\ListMatches,
 *     field?: 'organization_user_role_id'|'tag_ids'|'address_country_code'|'country_code'|'locale'|'created_at'
 *         |\Enlivy\Enums\Engagement\ListRuleFields,
 *     condition?: 'is'|'is_not'|'in'|'not_in'|'is_set'|'is_not_set'|'within_last_days'
 *         |\Enlivy\Enums\Engagement\ListRuleConditions,
 *     value?: string|int|array<string>|null,
 *     relation?: 'invoices'|'billing_schedules'|'proposals'|\Enlivy\Enums\Engagement\ListRuleRelations,
 *     filters?: array<string, mixed>|null,
 *     rules?: array<array{
 *         type: 'person'|'has'|'has_none'|'prospect',
 *         field?: 'organization_user_role_id'|'tag_ids'|'address_country_code'|'country_code'|'locale'|'created_at'
 *             |\Enlivy\Enums\Engagement\ListRuleFields,
 *         condition?: 'is'|'is_not'|'in'|'not_in'|'is_set'|'is_not_set'|'within_last_days'
 *             |\Enlivy\Enums\Engagement\ListRuleConditions,
 *         value?: string|int|array<string>|null,
 *         relation?: 'invoices'|'billing_schedules'|'proposals'|\Enlivy\Enums\Engagement\ListRuleRelations,
 *         filters?: array<string, mixed>|null,
 *     }>,
 * }
 * @method EngagementList restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class EngagementListService extends AbstractService
{
    use HasEventTrails;
    use HasRecordRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'engagement/lists';
    protected const ?string RESOURCE_CLASS = EngagementList::class;

    public const array AVAILABLE_INCLUDES = [
        'rules',
        'created_by_user',
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     deleted?: -1|0|1,
     *     include_meta?: 'navigation'|array<'navigation'>,
     *     q_in?: array<string>,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<EngagementList>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<EngagementList> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): EngagementList
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementList */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     name_lang_map: array<string, mixed>,
     *     audience: 'organization_users'|'prospects'|\Enlivy\Enums\Engagement\ListAudiences,
     *     match: 'all'|'any'|\Enlivy\Enums\Engagement\ListMatches,
     *     rules: array<RuleFields>,
     *     public_name_lang_map?: array<string, mixed>|null,
     *     description_lang_map?: array<string, mixed>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `rules.*.type`: `person`, `has` and `has_none` for an audience of `organization_users`, `prospect` for one of
     *   `prospects`, and `group` for either
     * - `rules.*.condition`: `tag_ids` takes `in`, `not_in`, `is_set` and `is_not_set`, `created_at` takes
     *   `within_last_days` alone, and every other field takes all but that one
     * - `rules.*.value`: one value for `is` and `is_not`, a list for `in` and `not_in`, a number of days for
     *   `within_last_days`, and none for `is_set` and `is_not_set`
     * - `rules.*.filters`: the filters the list of that `relation` takes, or the list of prospects for `prospect`.
     *   Refused are `q`, `q_in`, `ids`, `deleted`, `direction`, `include`, `order`, `order_by`, `limit`, `page`,
     *   `organization_user_id`, `organization_sender_user_id` and `organization_receiver_user_id`
     * - `rules.*.rules`: each as a rule outside a group, and a group holds no other group
     * In some cases:
     * - `rules.*.match` and `rules.*.rules` are required when `type` is `group`, and refused otherwise
     * - `rules.*.field`, `rules.*.condition`, `rules.*.rules.*.field` and `rules.*.rules.*.condition` are required
     *   when `type` is `person`, and refused otherwise
     * - `rules.*.relation` and `rules.*.rules.*.relation` are required when `type` is `has` or `has_none`, and refused
     *   otherwise
     * - `rules.*.value` and `rules.*.rules.*.value` are refused unless `type` is `person`
     * - `rules.*.filters` and `rules.*.rules.*.filters` are refused unless `type` is `has`, `has_none` or `prospect`
     */
    public function create(array $params, ?RequestOptions $opts = null): EngagementList
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementList */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * The `rules` sent replace all of its own.
     *
     * @param array{
     *     name_lang_map?: array<string, mixed>,
     *     public_name_lang_map?: array<string, mixed>|null,
     *     description_lang_map?: array<string, mixed>|null,
     *     match?: 'all'|'any'|\Enlivy\Enums\Engagement\ListMatches,
     *     rules?: array<RuleFields>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `rules.*.type`: `person`, `has` and `has_none` for an audience of `organization_users`, `prospect` for one of
     *   `prospects`, and `group` for either
     * - `rules.*.condition`: `tag_ids` takes `in`, `not_in`, `is_set` and `is_not_set`, `created_at` takes
     *   `within_last_days` alone, and every other field takes all but that one
     * - `rules.*.value`: one value for `is` and `is_not`, a list for `in` and `not_in`, a number of days for
     *   `within_last_days`, and none for `is_set` and `is_not_set`
     * - `rules.*.filters`: the filters the list of that `relation` takes, or the list of prospects for `prospect`.
     *   Refused are `q`, `q_in`, `ids`, `deleted`, `direction`, `include`, `order`, `order_by`, `limit`, `page`,
     *   `organization_user_id`, `organization_sender_user_id` and `organization_receiver_user_id`
     * - `rules.*.rules`: each as a rule outside a group, and a group holds no other group
     * Rows already stored:
     * - `rules`: what you send takes the place of every stored row, so send them all
     * In some cases:
     * - `rules.*.match` and `rules.*.rules` are required when `type` is `group`, and refused otherwise
     * - `rules.*.field`, `rules.*.condition`, `rules.*.rules.*.field` and `rules.*.rules.*.condition` are required
     *   when `type` is `person`, and refused otherwise
     * - `rules.*.relation` and `rules.*.rules.*.relation` are required when `type` is `has` or `has_none`, and refused
     *   otherwise
     * - `rules.*.value` and `rules.*.rules.*.value` are refused unless `type` is `person`
     * - `rules.*.filters` and `rules.*.rules.*.filters` are refused unless `type` is `has`, `has_none` or `prospect`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): EngagementList
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var EngagementList */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Count and sample the people a set of `rules` matches. Saves nothing.
     *
     * @param array{
     *     audience: 'organization_users'|'prospects'|\Enlivy\Enums\Engagement\ListAudiences,
     *     match: 'all'|'any'|\Enlivy\Enums\Engagement\ListMatches,
     *     rules: array<RuleFields>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `rules.*.type`: `person`, `has` and `has_none` for an audience of `organization_users`, `prospect` for one of
     *   `prospects`, and `group` for either
     * - `rules.*.condition`: `tag_ids` takes `in`, `not_in`, `is_set` and `is_not_set`, `created_at` takes
     *   `within_last_days` alone, and every other field takes all but that one
     * - `rules.*.value`: one value for `is` and `is_not`, a list for `in` and `not_in`, a number of days for
     *   `within_last_days`, and none for `is_set` and `is_not_set`
     * - `rules.*.filters`: the filters the list of that `relation` takes, or the list of prospects for `prospect`.
     *   Refused are `q`, `q_in`, `ids`, `deleted`, `direction`, `include`, `order`, `order_by`, `limit`, `page`,
     *   `organization_user_id`, `organization_sender_user_id` and `organization_receiver_user_id`
     * - `rules.*.rules`: each as a rule outside a group, and a group holds no other group
     * In some cases:
     * - `rules.*.match` and `rules.*.rules` are required when `type` is `group`, and refused otherwise
     * - `rules.*.field`, `rules.*.condition`, `rules.*.rules.*.field` and `rules.*.rules.*.condition` are required
     *   when `type` is `person`, and refused otherwise
     * - `rules.*.relation` and `rules.*.rules.*.relation` are required when `type` is `has` or `has_none`, and refused
     *   otherwise
     * - `rules.*.value` and `rules.*.rules.*.value` are refused unless `type` is `person`
     * - `rules.*.filters` and `rules.*.rules.*.filters` are refused unless `type` is `has`, `has_none` or `prospect`
     */
    public function preview(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/preview'), $params, $opts, EnlivyObject::class);
    }
}
