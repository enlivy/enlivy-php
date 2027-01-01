<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\Organization\ProspectActivity;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * What a member recorded against a prospect: calls, meetings, notes.
 *
 * Only the person who wrote an activity may change it, and the rows the system writes when a
 * prospect changes stage or assignee are never editable.
 */
class ProspectActivityService extends AbstractPortalService
{
    use HasFilters;
    use HasIncludes;

    protected const ?string RESOURCE_CLASS = ProspectActivity::class;

    public const array AVAILABLE_INCLUDES = [
        'performed_by_organization_user',
        'organization_prospect_stage_path',
    ];

    public const array AVAILABLE_FILTERS = [
        'performed_by_organization_user_id',
        'organization_report_id',
        'organization_file_id',
        'organization_prospect_stage_path_id',
        'activity_at_from',
        'activity_at_to',
        'created_at_from',
        'created_at_to',
    ];

    /**
     * @param array{
     *     performed_by_organization_user_id?: string,
     *     organization_report_id?: string,
     *     organization_file_id?: string,
     *     organization_prospect_stage_path_id?: string,
     *     activity_at_from?: string,
     *     activity_at_to?: string,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<ProspectActivity>
     */
    public function list(string $projectId, string $prospectId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<ProspectActivity> */
        return $this->requestCollection('GET', $this->portalPath($orgId, "projects/{$this->segment($projectId)}/prospects/{$this->segment($prospectId)}/activities"), $params, $opts);
    }

    /**
     * @param array{
     *     title: string,
     *     description?: string|null,
     *     outcome?: string|null,
     *     activity_at?: string|null,
     *     organization_report_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(string $projectId, string $prospectId, array $params, ?RequestOptions $opts = null): ProspectActivity
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var ProspectActivity */
        return $this->request('POST', $this->portalPath($orgId, "projects/{$this->segment($projectId)}/prospects/{$this->segment($prospectId)}/activities"), $params, $opts);
    }

    /**
     * @param array{
     *     title?: string,
     *     description?: string|null,
     *     outcome?: string|null,
     *     activity_at?: string|null,
     *     organization_report_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $projectId, string $prospectId, string $activityId, array $params, ?RequestOptions $opts = null): ProspectActivity
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var ProspectActivity */
        return $this->request('PUT', $this->portalPath($orgId, "projects/{$this->segment($projectId)}/prospects/{$this->segment($prospectId)}/activities/{$this->segment($activityId)}"), $params, $opts);
    }
}
