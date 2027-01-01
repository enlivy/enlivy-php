<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Report;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Report;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasDownload;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * `download()` answers the report's PDF; `layout` is `standard` or `compact` and `locale` a language
 * code or `auto`. A linked record prints its figures only to a reader who may open it.
 *
 * @phpstan-type DownloadFields array{
 *     layout?: 'standard'|'compact',
 *     locale?: string,
 *     organization_id?: string|null,
 * }
 */
class ReportService extends AbstractService
{
    use HasRestore;
    /** @use HasDownload<DownloadFields> */
    use HasDownload;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'reports';
    protected const ?string RESOURCE_CLASS = Report::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'report_schema',
        'organization_user',
        'organization_user_role',
        'deleted_by_user',
        'organization_project',
        'organization_task',
        'recipient_organization_user',
        'acknowledged_by_organization_user',
        'links',
        'schema_snapshot',
        'author_portal_access',
        'report_schema.report_schema_fields',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_report_schema_id',
        'organization_user_id',
        'organization_user_role_id',
        'organization_project_id',
        'report_date_from',
        'report_date_to',
        'reported_by_organization_user_id',
        'organization_task_id',
        'recipient_organization_user_id',
        'kind',
        'status',
        'awaiting_acknowledgement',
        'linked_type',
        'linked_id',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     organization_report_schema_id?: string,
     *     organization_user_role_id?: string,
     *     reported_by_organization_user_id?: string,
     *     report_date_from?: string,
     *     report_date_to?: string,
     *     kind?: 'daily_log'|'work_report'|'meeting_notes'|'acceptance'|'feedback'|'general'
     *         |\Enlivy\Enums\ReportSchema\Kinds,
     *     status?: 'draft'|'submitted'|'acknowledged'|\Enlivy\Enums\Report\Statuses,
     *     recipient_organization_user_id?: string,
     *     organization_task_id?: string,
     *     linked_type?: 'invoice'|'contract'|'receipt'|'proposal'|'billing_schedule'|'prospect'|'task',
     *     linked_id?: string,
     *     q_in?: string|array<string>,
     *     q?: string,
     *     organization_user_id?: string|array<string>,
     *     organization_project_id?: string|array<string>,
     *     awaiting_acknowledgement?: bool,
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
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Report> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Report
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Report */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_user_id: string,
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
     *     links?: array<array{type: 'invoice'|'contract'|'receipt'|'proposal'|'billing_schedule'|'prospect'
     *         |'task', id: string}>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `period_from` and `period_to` are required when the report schema covers a period, and refused when the report
     *   schema covers no period
     * - `recipient_organization_user_id` is required when the report schema requires a recipient, and taken when the
     *   report schema names a recipient
     * - `links.*.type` is the link types of the kind of the report schema
     */
    public function create(array $params, ?RequestOptions $opts = null): Report
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Report */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     organization_project_id?: string|null,
     *     organization_user_id?: string,
     *     organization_report_schema_id?: string,
     *     report_map?: array<string, mixed>,
     *     locale?: string,
     *     report_date?: string|null,
     *     period_from?: string,
     *     period_to?: string,
     *     recipient_organization_user_id?: string|null,
     *     organization_task_id?: string|null,
     *     status?: 'submitted'|\Enlivy\Enums\Report\Statuses,
     *     links?: array<array{type: 'invoice'|'contract'|'receipt'|'proposal'|'billing_schedule'|'prospect'
     *         |'task', id: string}>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `links`: what you send takes the place of every stored row, so send them all
     * In some cases:
     * - `period_from` and `period_to` are refused when the report schema covers no period
     * - `recipient_organization_user_id` is taken when the report schema names a recipient
     * - `links.*.type` is the link types of the kind of the report schema
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): Report
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Report */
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
     * Email a submitted report, with its PDF, to its recipient or to `send_to`, with up to ten `cc`.
     * A draft is refused. Each send is kept once in `reportNotificationLogs`.
     *
     * @param array{
     *     send_to?: string|null,
     *     cc?: array<string>|null,
     *     message?: string|null,
     *     locale?: 'auto'|'da'|'de'|'en'|'fr'|'nl'|'ro',
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `send_to` is required when the recipient of the report has no email address
     */
    public function email(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/email"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Apply `action` (`email`) to up to 100 `ids`. Each id answers in `results` with what happened to it.
     *
     * @param array{
     *     ids: array<string>,
     *     action: 'email'|\Enlivy\Enums\Report\NotificationLogTypes,
     *     cc?: array<string>|null,
     *     message?: string|null,
     *     locale?: 'auto'|'da'|'de'|'en'|'fr'|'nl'|'ro',
     *     organization_id?: string|null,
     * } $params
     */
    public function bulk(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/bulk'), $params, $opts, EnlivyObject::class);
    }
}
