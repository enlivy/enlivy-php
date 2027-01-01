<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Playbook;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasDownload;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasTagging;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type ProcedureProcessStepFields array{
 *     title?: string,
 *     content?: string,
 *     file_ids?: array<string>|null,
 *     organization_report_schema_id?: string|null,
 * }
 */
class PlaybookService extends AbstractService
{
    use HasRestore;
    use HasTagging;
    /** @use HasDownload<array{layout?: 'standard'|'standard_with_toc', organization_id?: string|null}> */
    use HasDownload;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'playbooks';
    protected const ?string RESOURCE_CLASS = Playbook::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'procedure_organization_owner_user',
        'deleted_by_user',
        'organization_project',
        'parent_organization_playbook',
        'tag_ids',
        'procedure_process_steps_files',
        'procedure_files',
    ];

    public const array AVAILABLE_FILTERS = [
        'id',
        'parent_organization_playbook_id',
        'organization_project_id',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
    ];

    /**
     * @param array{
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     organization_project_id?: string,
     *     parent_organization_playbook_id?: string,
     *     id?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both ends of a range, or neither: one alone is refused. They are `created_at_from` and `created_at_to`,
     *   `updated_at_from` and `updated_at_to`
     * @return Collection<Playbook>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Playbook> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Playbook
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Playbook */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     title: string,
     *     procedure_organization_owner_user_id: string,
     *     procedure_process_steps: array<ProcedureProcessStepFields>,
     *     procedure_process_checklist: array<mixed>,
     *     description?: string|null,
     *     organization_playbook_id?: string|null,
     *     organization_project_id?: string|null,
     *     procedure_video_url?: string|null,
     *     procedure_start_point?: string|null,
     *     procedure_start_point_inputs?: array<mixed>|null,
     *     procedure_files?: array<string>|null,
     *     procedure_end_point?: string|null,
     *     procedure_end_point_outputs?: array<mixed>|null,
     *     procedure_best_practices?: array<mixed>|null,
     *     procedure_faqs?: array<array{q: string, a: string}>|null,
     *     locale?: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(array $params, ?RequestOptions $opts = null): Playbook
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Playbook */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     title?: string,
     *     description?: string|null,
     *     organization_playbook_id?: string|null,
     *     organization_project_id?: string|null,
     *     procedure_organization_owner_user_id?: string,
     *     procedure_video_url?: string|null,
     *     procedure_start_point?: string|null,
     *     procedure_start_point_inputs?: array<mixed>|null,
     *     procedure_process_steps?: array<ProcedureProcessStepFields>,
     *     procedure_process_checklist?: array<mixed>,
     *     procedure_files?: array<string>|null,
     *     procedure_end_point?: string|null,
     *     procedure_end_point_outputs?: array<mixed>|null,
     *     procedure_best_practices?: array<mixed>|null,
     *     procedure_faqs?: array<array{q: string, a: string}>|null,
     *     locale?: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `procedure_process_steps` and `procedure_faqs`: what you send takes the place of every stored row, so send
     *   them all
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): Playbook
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Playbook */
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
     *     limit?: int,
     *     page?: int,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<EnlivyObject>
     */
    public function listRevisions(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, []);
        $this->validateFilters($params, []);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/revisions"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function retrieveRevision(string $id, string $revisionId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params, []);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/revisions/{$this->segment($revisionId)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function deleteRevision(string $id, string $revisionId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/revisions/{$this->segment($revisionId)}"), $params, $opts, EnlivyObject::class);
    }
}
