<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Report;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\ReportSchemaField;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class ReportSchemaFieldService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = ReportSchemaField::class;

    public const array AVAILABLE_INCLUDES = [
        'report_schema',
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     limit?: int,
     *     page?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<ReportSchemaField>
     */
    public function list(string $schemaId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<ReportSchemaField> */
        return $this->requestCollection('GET', $this->orgPath($orgId, "report-schemas/{$this->segment($schemaId)}/fields"), $params, $opts);
    }

    /**
     * @param array{
     *     title: string,
     *     type: value-of<\Enlivy\Enums\Fields>|\Enlivy\Enums\Fields,
     *     title_lang_map?: array<string, mixed>,
     *     description_lang_map?: array<string, mixed>,
     *     options_lang_map?: array<string, mixed>,
     *     is_required?: bool,
     *     default?: string|null,
     *     order?: int|null,
     *     style_settings?: array<string, mixed>,
     *     conditional_logic_settings?: array<string, mixed>|null,
     *     instructions_lang_map?: array<string, mixed>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(string $schemaId, array $params, ?RequestOptions $opts = null): ReportSchemaField
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var ReportSchemaField */
        return $this->request('POST', $this->orgPath($orgId, "report-schemas/{$this->segment($schemaId)}/fields"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $schemaId, string $fieldId, array $params = [], ?RequestOptions $opts = null): ReportSchemaField
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var ReportSchemaField */
        return $this->request('GET', $this->orgPath($orgId, "report-schemas/{$this->segment($schemaId)}/fields/{$this->segment($fieldId)}"), $params, $opts);
    }

    /**
     * @param array{
     *     title?: string,
     *     title_lang_map?: array<string, mixed>,
     *     description_lang_map?: array<string, mixed>,
     *     options_lang_map?: array<string, mixed>,
     *     type?: value-of<\Enlivy\Enums\Fields>|\Enlivy\Enums\Fields,
     *     is_required?: bool,
     *     default?: string|null,
     *     order?: int|null,
     *     style_settings?: array<string, mixed>,
     *     conditional_logic_settings?: array<string, mixed>|null,
     *     instructions_lang_map?: array<string, mixed>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $schemaId, string $fieldId, array $params, ?RequestOptions $opts = null): ReportSchemaField
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var ReportSchemaField */
        return $this->request('PUT', $this->orgPath($orgId, "report-schemas/{$this->segment($schemaId)}/fields/{$this->segment($fieldId)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $schemaId, string $fieldId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, "report-schemas/{$this->segment($schemaId)}/fields/{$this->segment($fieldId)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function restore(string $schemaId, string $fieldId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, "report-schemas/{$this->segment($schemaId)}/fields/restore/{$this->segment($fieldId)}"), $params, $opts, EnlivyObject::class);
    }
}
