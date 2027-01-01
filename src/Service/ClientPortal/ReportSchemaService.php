<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\Organization\ReportSchema;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Util\RequestOptions;

class ReportSchemaService extends AbstractPortalService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = ReportSchema::class;

    public const array AVAILABLE_INCLUDES = [
        'report_schema_fields',
    ];

    public const array AVAILABLE_FILTERS = [
        'access_ability',
        'access_project_id',
        'kind',
        'title',
        'description',
        'id',
    ];

    /**
     * @param array{
     *     access_ability?: 'create'|'view_own'|'view_others'|'edit_own',
     *     access_project_id?: string,
     *     kind?: 'daily_log'|'work_report'|'meeting_notes'|'acceptance'|'feedback'|'general'
     *         |\Enlivy\Enums\ReportSchema\Kinds,
     *     id?: string,
     *     title?: string,
     *     description?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<ReportSchema>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params);
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<ReportSchema> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'report-schemas'), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): ReportSchema
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var ReportSchema */
        return $this->request('GET', $this->portalPath($orgId, "report-schemas/{$this->segment($id)}"), $params, $opts);
    }
}
