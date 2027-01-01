<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Prospect;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type LinkFields array{
 *     kind: value-of<\Enlivy\Enums\WebLinkKinds>|\Enlivy\Enums\WebLinkKinds,
 *     url: string,
 *     label?: string|null,
 * }
 */
class ProspectService extends AbstractPortalService
{
    use HasFilters;
    use HasIncludes;

    protected const ?string RESOURCE_CLASS = Prospect::class;

    public const array AVAILABLE_INCLUDES = [
        'organization_prospect_stage',
        'assigned_organization_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
        'organization_prospect_stage_id',
        'organization_prospect_pipeline_id',
        'assigned_organization_user_id',
        'assigned_organization_project_id',
        'source_type',
        'email',
        'source_channel',
        'source_medium',
        'source_campaign',
        'is_stalled',
        'state_qualified_at_from',
        'state_qualified_at_to',
        'state_disqualified_at_from',
        'state_disqualified_at_to',
        'state_won_at_from',
        'state_won_at_to',
        'state_lost_at_from',
        'state_lost_at_to',
        'assignment',
    ];

    public const array FILTERS_ACROSS_PROJECTS = [...self::AVAILABLE_FILTERS, 'organization_project_id'];

    /**
     * @param array{
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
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
     *     assignment?: 'mine'|'unassigned'|'all',
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<Prospect>
     */
    public function list(string $projectId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Prospect> */
        return $this->requestCollection('GET', $this->portalPath($orgId, "projects/{$this->segment($projectId)}/prospects"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_prospect_stage_id: string,
     *     assigned_organization_user_id?: string|null,
     *     title?: string|null,
     *     first_name?: string|null,
     *     last_name?: string|null,
     *     company_name?: string|null,
     *     email?: string|null,
     *     country_code?: string|null,
     *     phone_number?: string|null,
     *     phone_number_country_code?: string|null,
     *     links?: array<LinkFields>|null,
     *     source_type?: 'inbound'|'outbound'|\Enlivy\Enums\Prospect\SourceTypes|null,
     *     source_channel?: string|null,
     *     source_medium?: string|null,
     *     source_campaign?: string|null,
     *     source_term?: string|null,
     *     source_content?: string|null,
     *     source_click_id?: string|null,
     *     summary?: string|null,
     *     budget?: int|float|string|null,
     *     budget_currency?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(string $projectId, array $params, ?RequestOptions $opts = null): Prospect
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Prospect */
        return $this->request('POST', $this->portalPath($orgId, "projects/{$this->segment($projectId)}/prospects"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $projectId, string $id, array $params = [], ?RequestOptions $opts = null): Prospect
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Prospect */
        return $this->request('GET', $this->portalPath($orgId, "projects/{$this->segment($projectId)}/prospects/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_prospect_stage_id?: string,
     *     assigned_organization_user_id?: string|null,
     *     title?: string|null,
     *     first_name?: string|null,
     *     last_name?: string|null,
     *     company_name?: string|null,
     *     email?: string|null,
     *     country_code?: string|null,
     *     phone_number?: string|null,
     *     phone_number_country_code?: string|null,
     *     links?: array<LinkFields>|null,
     *     source_type?: 'inbound'|'outbound'|\Enlivy\Enums\Prospect\SourceTypes|null,
     *     source_channel?: string|null,
     *     source_medium?: string|null,
     *     source_campaign?: string|null,
     *     source_term?: string|null,
     *     source_content?: string|null,
     *     source_click_id?: string|null,
     *     summary?: string|null,
     *     budget?: int|float|string|null,
     *     budget_currency?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `links`: what you send takes the place of every stored row, so send them all
     */
    public function update(string $projectId, string $id, array $params, ?RequestOptions $opts = null): Prospect
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Prospect */
        return $this->request('PUT', $this->portalPath($orgId, "projects/{$this->segment($projectId)}/prospects/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * Every prospect the member can reach, across all their projects.
     *
     * @param array{
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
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
     *     assignment?: 'mine'|'unassigned'|'all',
     *     organization_project_id?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<Prospect>
     */
    public function listAcrossProjects(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params, self::FILTERS_ACROSS_PROJECTS);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Prospect> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'prospects'), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieveAcrossProjects(string $id, array $params = [], ?RequestOptions $opts = null): Prospect
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Prospect */
        return $this->request('GET', $this->portalPath($orgId, "prospects/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * Move a prospect along a stage path, recording the activity that justifies the move.
     *
     * Takes a required `organization_prospect_stage_path_id` that leaves the prospect's current
     * stage, plus an optional `description`, `outcome` and `organization_report_id`.
     *
     * @param array{
     *     organization_prospect_stage_path_id: string,
     *     description?: string|null,
     *     outcome?: string|null,
     *     organization_report_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function advance(string $projectId, string $id, array $params, ?RequestOptions $opts = null): Prospect
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Prospect */
        return $this->request('POST', $this->portalPath($orgId, "projects/{$this->segment($projectId)}/prospects/{$this->segment($id)}/advance"), $params, $opts);
    }
}
