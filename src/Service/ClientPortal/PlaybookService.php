<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Playbook;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Util\RequestOptions;

class PlaybookService extends AbstractPortalService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = Playbook::class;

    public const array AVAILABLE_INCLUDES = [
        'tag_ids',
        'procedure_process_steps_files',
        'procedure_files',
    ];

    public const array AVAILABLE_FILTERS = [
        'access_ability',
        'access_project_id',
        'organization_project_id',
        'id',
        'parent_organization_playbook_id',
    ];

    /**
     * @param array{
     *     access_ability?: 'view'|'edit'|'view_revisions'|'download',
     *     access_project_id?: string,
     *     organization_project_id?: string,
     *     id?: string,
     *     parent_organization_playbook_id?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<Playbook>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params);
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Playbook> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'playbooks'), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Playbook
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Playbook */
        return $this->request('GET', $this->portalPath($orgId, "playbooks/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     title?: string,
     *     description?: string|null,
     *     procedure_video_url?: string|null,
     *     procedure_start_point?: string|null,
     *     procedure_start_point_inputs?: array<mixed>|null,
     *     procedure_process_steps?: array<array{
     *         title?: string,
     *         content?: string,
     *         file_ids?: array<mixed>|null,
     *         organization_report_schema_id?: string|null,
     *     }>,
     *     procedure_process_checklist?: array<mixed>,
     *     procedure_files?: array<mixed>|null,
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
        return $this->request('PUT', $this->portalPath($orgId, "playbooks/{$this->segment($id)}"), $params, $opts);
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
        $this->validateFilters($params, []);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestCollection('GET', $this->portalPath($orgId, "playbooks/{$this->segment($id)}/revisions"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function retrieveRevision(string $id, string $revisionId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->portalPath($orgId, "playbooks/{$this->segment($id)}/revisions/{$this->segment($revisionId)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{layout?: 'standard', organization_id?: string|null} $params */
    public function download(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->portalPath($orgId, "playbooks/{$this->segment($id)}/download"), $params, $opts);
    }
}
