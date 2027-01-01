<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Prospect;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\ProspectStage;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasReorder;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type ReorderFields array{
 *     organization_prospect_stage_ids: array<string>,
 *     number_from?: int,
 *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
 *     organization_id?: string|null,
 * }
 */
class ProspectStageService extends AbstractService
{
    use HasRestore;
    /** @use HasReorder<ProspectStage, ReorderFields> */
    use HasReorder;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'prospect-stages';
    protected const ?string RESOURCE_CLASS = ProspectStage::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'deleted_by_user',
        'paths',
        'pipeline',
    ];

    public const array AVAILABLE_FILTERS = [
        'title',
        'description',
        'organization_prospect_pipeline_id',
    ];

    /**
     * @param array{
     *     title?: string,
     *     description?: string,
     *     organization_prospect_pipeline_id?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<ProspectStage>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<ProspectStage> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): ProspectStage
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ProspectStage */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     title_lang_map: array<string, mixed>,
     *     stage_type: 'open'|'qualified'|'disqualified'|'won'|'lost'|\Enlivy\Enums\Prospect\StageTypes,
     *     organization_prospect_pipeline_id?: string|null,
     *     description_lang_map?: array<string, mixed>|null,
     *     rgba_color_code?: string|null,
     *     order?: int|null,
     *     is_stuck_threshold_days?: int|null,
     *     paths?: array<array{
     *         to_organization_prospect_stage_id: string,
     *         title_lang_map: array<string, mixed>,
     *         description_lang_map?: array<string, mixed>|null,
     *         order?: int|null,
     *         is_active?: bool|null,
     *         has_activity_description?: bool|null,
     *         has_activity_outcome?: bool|null,
     *         has_activity_report_schema?: bool|null,
     *         organization_report_schema_id?: string|null,
     *     }>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `paths.*.organization_report_schema_id` is required when `has_activity_report_schema` is `true`
     */
    public function create(array $params, ?RequestOptions $opts = null): ProspectStage
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ProspectStage */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     organization_prospect_pipeline_id?: string,
     *     title_lang_map?: array<string, mixed>,
     *     description_lang_map?: array<string, mixed>|null,
     *     stage_type?: 'open'|'qualified'|'disqualified'|'won'|'lost'|\Enlivy\Enums\Prospect\StageTypes,
     *     rgba_color_code?: string|null,
     *     order?: int|null,
     *     is_stuck_threshold_days?: int|null,
     *     paths?: array<array{
     *         id?: string,
     *         to_organization_prospect_stage_id?: string,
     *         title_lang_map?: array<string, mixed>,
     *         description_lang_map?: array<string, mixed>|null,
     *         order?: int|null,
     *         is_active?: bool|null,
     *         has_activity_description?: bool|null,
     *         has_activity_outcome?: bool|null,
     *         has_activity_report_schema?: bool|null,
     *         organization_report_schema_id?: string|null,
     *         _deleted?: bool|null,
     *     }>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `paths`: a row with the `id` of a stored one changes it, one without `id` is added beside the stored ones, and
     *   one with `id` and `_deleted` is removed. What you leave out stays
     * In some cases:
     * - `paths.*.to_organization_prospect_stage_id` and `paths.*.title_lang_map` are required without `id`
     * - `paths.*.organization_report_schema_id` is required when `has_activity_report_schema` is `true`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): ProspectStage
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var ProspectStage */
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
