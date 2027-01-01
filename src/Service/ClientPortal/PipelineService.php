<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\ProspectPipeline;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * The pipelines a portal member may work, and the board for each.
 *
 * What a member sees is decided by the grant they hold on that pipeline, so two people can open
 * the same board and be shown different prospects.
 */
class PipelineService extends AbstractPortalService
{
    use HasFilters;
    use HasIncludes;

    protected const ?string RESOURCE_CLASS = ProspectPipeline::class;

    public const array AVAILABLE_INCLUDES = [
        'stages',
        'stages.paths',
    ];

    public const array AVAILABLE_FILTERS = [];

    /**
     * Every pipeline the member can reach, across all their projects.
     *
     * @param array{
     *     limit?: int,
     *     page?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<ProspectPipeline>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<ProspectPipeline> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'pipelines'), $params, $opts);
    }

    /**
     * @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params
     * @return Collection<ProspectPipeline>
     */
    public function listForProject(string $projectId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params, []);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<ProspectPipeline> */
        return $this->requestCollection('GET', $this->portalPath($orgId, "projects/{$this->segment($projectId)}/pipelines"), $params, $opts);
    }

    /**
     * Columns of prospects by stage, with the pipeline's totals in `meta`.
     *
     * @param array{
     *     stage_types?: 'open'|'qualified'|'disqualified'|'won'|'lost'|\Enlivy\Enums\Prospect\StageTypes|array<'open'
     *         |'qualified'|'disqualified'|'won'|'lost'|\Enlivy\Enums\Prospect\StageTypes>,
     *     source_type?: 'inbound'|'outbound'|\Enlivy\Enums\Prospect\SourceTypes,
     *     assignment?: 'mine'|'unassigned'|'all',
     *     assigned_organization_user_id?: string,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     organization_project_id?: string,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both `created_at_from` and `created_at_to`, or neither: one alone is refused
     */
    public function board(string $pipelineId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->portalPath($orgId, "pipelines/{$this->segment($pipelineId)}/board"), $params, $opts, EnlivyObject::class);
    }

    /**
     * @param array{
     *     stage_types?: 'open'|'qualified'|'disqualified'|'won'|'lost'|\Enlivy\Enums\Prospect\StageTypes|array<'open'
     *         |'qualified'|'disqualified'|'won'|'lost'|\Enlivy\Enums\Prospect\StageTypes>,
     *     source_type?: 'inbound'|'outbound'|\Enlivy\Enums\Prospect\SourceTypes,
     *     assignment?: 'mine'|'unassigned'|'all',
     *     assigned_organization_user_id?: string,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both `created_at_from` and `created_at_to`, or neither: one alone is refused
     */
    public function boardForProject(string $projectId, string $pipelineId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->portalPath($orgId, "projects/{$this->segment($projectId)}/pipelines/{$this->segment($pipelineId)}/board"), $params, $opts, EnlivyObject::class);
    }
}
