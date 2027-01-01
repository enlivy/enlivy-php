<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Report;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\ReportSchema;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class ReportSchemaService extends AbstractService
{
    use HasRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'report-schemas';
    protected const ?string RESOURCE_CLASS = ReportSchema::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'report_schema_fields',
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'id',
        'title',
        'description',
        'kind',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     title?: string,
     *     description?: string,
     *     kind?: 'daily_log'|'work_report'|'meeting_notes'|'acceptance'|'feedback'|'general'
     *         |\Enlivy\Enums\ReportSchema\Kinds,
     *     id?: string,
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
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<ReportSchema> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): ReportSchema
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ReportSchema */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     kind: 'daily_log'|'work_report'|'meeting_notes'|'acceptance'|'feedback'|'general'
     *         |\Enlivy\Enums\ReportSchema\Kinds,
     *     title: string,
     *     frequency: 'on_demand'|'daily'|'weekly'|'quarterly'|\Enlivy\Enums\ReportSchema\Frequencies,
     *     acknowledgement?: 'none'|'optional'|'required'|\Enlivy\Enums\ReportSchema\Requirements,
     *     title_lang_map?: array<string, mixed>,
     *     description_lang_map?: array<string, mixed>,
     *     instructions_lang_map?: array<string, mixed>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `acknowledgement` is `none` alone for the kinds `daily_log` and feedback, and `required` alone for acceptance
     */
    public function create(array $params, ?RequestOptions $opts = null): ReportSchema
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ReportSchema */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     kind?: 'daily_log'|'work_report'|'meeting_notes'|'acceptance'|'feedback'|'general'
     *         |\Enlivy\Enums\ReportSchema\Kinds,
     *     acknowledgement?: 'none'|'optional'|'required'|\Enlivy\Enums\ReportSchema\Requirements,
     *     title?: string,
     *     title_lang_map?: array<string, mixed>,
     *     description_lang_map?: array<string, mixed>,
     *     instructions_lang_map?: array<string, mixed>,
     *     frequency?: 'on_demand'|'daily'|'weekly'|'quarterly'|\Enlivy\Enums\ReportSchema\Frequencies,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `acknowledgement` is `none` alone for the kinds `daily_log` and feedback, and `required` alone for acceptance
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): ReportSchema
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ReportSchema */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
