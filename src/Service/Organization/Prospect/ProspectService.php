<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Prospect;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Prospect;
use Enlivy\Organization\ProspectDuplicate;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasDownload;
use Enlivy\Service\Concern\HasImports;
use Enlivy\Service\Concern\HasResumableImports;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type ProspectFields array{
 *     organization_prospect_stage_id?: string|null,
 *     linked_organization_user_id?: string|null,
 *     assigned_organization_user_id?: string|null,
 *     title?: string|null,
 *     assigned_organization_project_id?: string|null,
 *     first_name?: string|null,
 *     last_name?: string|null,
 *     company_name?: string|null,
 *     email?: string|null,
 *     country_code?: string|null,
 *     phone_number?: string|null,
 *     phone_number_country_code?: string|null,
 *     links?: array<array{
 *         kind: value-of<\Enlivy\Enums\WebLinkKinds>|\Enlivy\Enums\WebLinkKinds,
 *         url: string,
 *         label?: string|null,
 *     }>|null,
 *     source_type?: 'inbound'|'outbound'|\Enlivy\Enums\Prospect\SourceTypes|null,
 *     source_channel?: string|null,
 *     source_medium?: string|null,
 *     source_campaign?: string|null,
 *     source_term?: string|null,
 *     source_content?: string|null,
 *     source_click_id?: string|null,
 *     source_referrer_organization_user_id?: string|null,
 *     summary?: string|null,
 *     budget?: int|float|string|null,
 *     budget_currency?: string|null,
 *     state_qualified_at?: string|null,
 *     state_disqualified_at?: string|null,
 *     state_disqualified_reason?: string|null,
 *     state_won_at?: string|null,
 *     state_lost_at?: string|null,
 *     state_lost_reason?: string|null,
 *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
 *     organization_id?: string|null,
 * }
 * @phpstan-type DownloadFields array{
 *     layout?: 'template_1',
 *     locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro',
 *     organization_id?: string|null,
 * }
 * @phpstan-type ImportFields array{
 *     job_file: \CURLFile|\CURLStringFile,
 *     start_from_row: int,
 *     end_at_row?: int,
 *     default_organization_prospect_stage_id?: string|null,
 *     default_assigned_organization_project_id?: string|null,
 *     default_assigned_organization_user_id?: string|null,
 *     default_source_type?: 'inbound'|'outbound'|\Enlivy\Enums\Prospect\SourceTypes|null,
 *     default_source_channel?: string|null,
 *     default_source_medium?: string|null,
 *     default_source_campaign?: string|null,
 *     default_country_code?: string|null,
 *     default_phone_country_code?: string|null,
 *     field_position_name?: int|null,
 *     field_position_first_name?: int|null,
 *     field_position_last_name?: int|null,
 *     field_position_company_name?: int|null,
 *     field_position_email?: int|null,
 *     field_position_phone_number?: string|null,
 *     field_position_phone_number_country_code?: int|null,
 *     field_position_country_code?: int|null,
 *     field_position_budget?: int|null,
 *     field_position_budget_currency?: int|null,
 *     field_position_source_type?: int|null,
 *     field_position_source_channel?: int|null,
 *     field_position_source_medium?: int|null,
 *     field_position_source_campaign?: int|null,
 *     field_position_source_term?: int|null,
 *     field_position_source_content?: int|null,
 *     field_position_source_click_id?: int|null,
 *     field_position_organization_prospect_stage_id?: int|null,
 *     field_position_assigned_organization_project_id?: int|null,
 *     field_position_assigned_organization_user_id?: int|null,
 *     field_position_summary?: array<int>|null,
 *     field_position_activity_title?: int|null,
 *     field_position_activity_description?: array<int>|null,
 *     field_position_activity_outcome?: array<int>|null,
 *     default_activity_title?: string|null,
 *     organization_id?: string|null,
 * }
 */
class ProspectService extends AbstractService
{
    use HasRestore;
    /** @use HasDownload<DownloadFields> */
    use HasDownload;
    /** @use HasImports<ImportFields> */
    use HasImports;
    use HasResumableImports;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'prospects';
    protected const ?string RESOURCE_CLASS = Prospect::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_prospect_stage',
        'linked_organization_user',
        'assigned_organization_user',
        'assigned_organization_project',
        'source_referrer_organization_user',
        'created_by_user',
        'deleted_by_user',
        'proposals',
        'organization_tasks',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_prospect_stage_id',
        'organization_prospect_pipeline_id',
        'assigned_organization_user_id',
        'assigned_organization_project_id',
        'source_type',
        'source_channel',
        'source_medium',
        'source_campaign',
        'is_stalled',
        'email',
        'state_qualified_at_from',
        'state_qualified_at_to',
        'state_disqualified_at_from',
        'state_disqualified_at_to',
        'state_won_at_from',
        'state_won_at_to',
        'state_lost_at_from',
        'state_lost_at_to',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     organization_prospect_stage_id?: string,
     *     organization_prospect_pipeline_id?: string,
     *     assigned_organization_user_id?: string,
     *     assigned_organization_project_id?: string,
     *     source_type?: 'inbound'|'outbound'|\Enlivy\Enums\Prospect\SourceTypes,
     *     email?: string,
     *     source_channel?: string,
     *     source_medium?: string,
     *     source_campaign?: string,
     *     is_stalled?: bool,
     *     state_qualified_at_from?: string,
     *     state_qualified_at_to?: string,
     *     state_disqualified_at_from?: string,
     *     state_disqualified_at_to?: string,
     *     state_won_at_from?: string,
     *     state_won_at_to?: string,
     *     state_lost_at_from?: string,
     *     state_lost_at_to?: string,
     *     q?: string,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both ends of a range, or neither: one alone is refused. They are `state_qualified_at_from` and
     *   `state_qualified_at_to`, `state_disqualified_at_from` and `state_disqualified_at_to`, `state_won_at_from` and
     *   `state_won_at_to`, `state_lost_at_from` and `state_lost_at_to`, `created_at_from` and `created_at_to`,
     *   `updated_at_from` and `updated_at_to`
     * @return Collection<Prospect>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Prospect> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Prospect
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Prospect */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param ProspectFields $params In some cases:
     * - `first_name` is required without `company_name`
     * - `company_name` is required without `first_name`
     */
    public function create(array $params, ?RequestOptions $opts = null): Prospect
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Prospect */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param ProspectFields $params Rows already stored:
     * - `links`: what you send takes the place of every stored row, so send them all
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): Prospect
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Prospect */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * @param array{
     *     stage_types?: 'open'|'qualified'|'disqualified'|'won'|'lost'|\Enlivy\Enums\Prospect\StageTypes|array<'open'
     *         |'qualified'|'disqualified'|'won'|'lost'|\Enlivy\Enums\Prospect\StageTypes>,
     *     assigned_organization_user_id?: string,
     *     assigned_organization_project_id?: string,
     *     source_type?: 'inbound'|'outbound'|\Enlivy\Enums\Prospect\SourceTypes,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     q?: string,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both `created_at_from` and `created_at_to`, or neither: one alone is refused
     */
    public function board(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params, []);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/board'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Advance a prospect to the next stage.
     *
     * @param array{
     *     organization_prospect_stage_path_id: string,
     *     performed_by_organization_user_id?: string|null,
     *     description?: string|null,
     *     outcome?: string|null,
     *     organization_report_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `organization_prospect_stage_path_id`: a path that leaves the prospect's current stage;
     *   `prospectStages->retrieve()` lists them under the include `paths`
     */
    public function advance(string $id, array $params, ?RequestOptions $opts = null): Prospect
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Prospect */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/advance"), $params, $opts);
    }

    /**
     * Reorders within the prospect's own column; changing column is `advance()` or a stage update.
     * Name the neighbours it lands between, or `place` it at the `top` or `bottom`.
     *
     * @param array{
     *     place?: 'top'|'bottom'|null,
     *     previous_organization_prospect_id?: string|null,
     *     next_organization_prospect_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `place` is refused with `previous_organization_prospect_id` or `next_organization_prospect_id`
     */
    public function moveOnBoard(string $id, array $params, ?RequestOptions $opts = null): Prospect
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Prospect */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/board-position"), $params, $opts);
    }

    /**
     * @param array{organization_id?: string|null} $params
     * @return Collection<ProspectDuplicate>
     */
    public function duplicates(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params, []);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<ProspectDuplicate> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/duplicates"), $params, $opts, ProspectDuplicate::class);
    }

    /**
     * @param array{
     *     merge_organization_prospect_ids: array<string>,
     *     field_choices?: array<string, string>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function merge(string $id, array $params, ?RequestOptions $opts = null): Prospect
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Prospect */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/merge"), $params, $opts);
    }
}
