<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Report;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Util\RequestOptions;

class ReportService extends AbstractPortalService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = Report::class;

    public const array AVAILABLE_INCLUDES = [
        'report_schema',
        'organization_user',
        'organization_project',
        'recipient_organization_user',
        'links',
        'schema_snapshot',
        'report_schema.report_schema_fields',
    ];

    public const array AVAILABLE_FILTERS = [
        'reported_by_organization_user_id',
        'report_date_from',
        'report_date_to',
        'organization_project_id',
        'organization_report_schema_id',
        'organization_task_id',
        'recipient_organization_user_id',
        'kind',
        'status',
        'awaiting_acknowledgement',
        'from_others',
        'linked_type',
        'linked_id',
        'organization_user_id',
        'organization_user_role_id',
    ];

    /**
     * @param array{
     *     role?: 'author'|'recipient'|\Enlivy\Enums\Report\Roles,
     *     organization_report_schema_id?: array<string>,
     *     organization_project_id?: array<string>,
     *     report_date_from?: string,
     *     report_date_to?: string,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     reported_by_organization_user_id?: string,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both ends of a range, or neither: one alone is refused. They are `report_date_from` and `report_date_to`,
     *   `created_at_from` and `created_at_to`, `updated_at_from` and `updated_at_to`
     */
    public function overview(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->portalPath($orgId, 'reports/overview'), $params, $opts, EnlivyObject::class);
    }

    /**
     * How many reports `list()` holds under the same filters and the time worked, also by month, author and schema.
     *
     * @param array{
     *     reported_by_organization_user_id?: string,
     *     report_date_from?: string,
     *     report_date_to?: string,
     *     organization_project_id?: string,
     *     organization_report_schema_id?: string,
     *     organization_task_id?: string,
     *     recipient_organization_user_id?: string,
     *     kind?: 'daily_log'|'work_report'|'meeting_notes'|'acceptance'|'feedback'|'general'
     *         |\Enlivy\Enums\ReportSchema\Kinds,
     *     status?: 'draft'|'submitted'|'acknowledged'|\Enlivy\Enums\Report\Statuses,
     *     awaiting_acknowledgement?: bool,
     *     from_others?: bool,
     *     linked_type?: 'invoice'|'contract'|'receipt'|'proposal'|'billing_schedule'|'prospect'|'task',
     *     linked_id?: string,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both `report_date_from` and `report_date_to`, or neither: one alone is refused
     * - `linked_type` and `linked_id` are sent together
     */
    public function summary(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->portalPath($orgId, 'reports/summary'), $params, $opts, EnlivyObject::class);
    }

    /**
     * @param array{
     *     reported_by_organization_user_id?: string,
     *     report_date_from?: string,
     *     report_date_to?: string,
     *     organization_project_id?: string,
     *     organization_report_schema_id?: string,
     *     organization_task_id?: string,
     *     recipient_organization_user_id?: string,
     *     kind?: 'daily_log'|'work_report'|'meeting_notes'|'acceptance'|'feedback'|'general'
     *         |\Enlivy\Enums\ReportSchema\Kinds,
     *     status?: 'draft'|'submitted'|'acknowledged'|\Enlivy\Enums\Report\Statuses,
     *     awaiting_acknowledgement?: bool,
     *     from_others?: bool,
     *     linked_type?: 'invoice'|'contract'|'receipt'|'proposal'|'billing_schedule'|'prospect'|'task',
     *     linked_id?: string,
     *     organization_user_id?: string|array<string>,
     *     organization_user_role_id?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both `report_date_from` and `report_date_to`, or neither: one alone is refused
     * - `linked_type` and `linked_id` are sent together
     * @return Collection<Report>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params);
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Report> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'reports'), $params, $opts);
    }

    /**
     * @param array{
     *     organization_report_schema_id: string,
     *     organization_project_id?: string|null,
     *     report_map?: array<string, mixed>,
     *     locale?: string,
     *     report_date?: string|null,
     *     period_from?: string,
     *     period_to?: string,
     *     recipient_organization_user_id?: string|null,
     *     organization_task_id?: string|null,
     *     status?: 'draft'|'submitted'|\Enlivy\Enums\Report\Statuses,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `period_from` and `period_to` are required when the report schema covers a period, and refused when the report
     *   schema covers no period
     * - `recipient_organization_user_id` is required when the report schema requires a recipient, and taken when the
     *   report schema names a recipient
     */
    public function create(array $params, ?RequestOptions $opts = null): Report
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Report */
        return $this->request('POST', $this->portalPath($orgId, 'reports'), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Report
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Report */
        return $this->request('GET', $this->portalPath($orgId, "reports/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     report_map?: array<string, mixed>,
     *     locale?: string,
     *     report_date?: string|null,
     *     period_from?: string,
     *     period_to?: string,
     *     recipient_organization_user_id?: string|null,
     *     organization_task_id?: string|null,
     *     status?: 'submitted'|\Enlivy\Enums\Report\Statuses,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `period_from` and `period_to` are refused when the report schema covers no period
     * - `recipient_organization_user_id` is taken when the report schema names a recipient
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): Report
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Report */
        return $this->request('PUT', $this->portalPath($orgId, "reports/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * Only the report's recipient acknowledges it, once it is submitted under a schema that asks for
     * acknowledgement; `can_acknowledge` on the report says whether the reader may.
     *
     * @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params
     */
    public function acknowledge(string $id, array $params = [], ?RequestOptions $opts = null): Report
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Report */
        return $this->request('POST', $this->portalPath($orgId, "reports/{$this->segment($id)}/acknowledge"), $params, $opts);
    }

    /**
     * The report's PDF, for a reader whose access opens it. `layout` is `standard` or `compact`,
     * `locale` a language code or `auto`.
     *
     * @param array{
     *     layout?: 'standard'|'compact',
     *     locale?: string,
     *     organization_id?: string|null,
     * } $params
     */
    public function download(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->portalPath($orgId, "reports/{$this->segment($id)}/download"), $params, $opts);
    }
}
