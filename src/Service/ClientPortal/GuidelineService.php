<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Guideline;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Util\RequestOptions;

class GuidelineService extends AbstractPortalService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = Guideline::class;

    public const array AVAILABLE_INCLUDES = [
        'tag_ids',
    ];

    public const array AVAILABLE_FILTERS = [
        'access_ability',
        'access_project_id',
        'organization_project_id',
        'id',
    ];

    /**
     * @param array{
     *     access_ability?: 'view'|'edit'|'view_revisions'|'download',
     *     access_project_id?: string,
     *     organization_project_id?: string,
     *     id?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<Guideline>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params);
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Guideline> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'guidelines'), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Guideline
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Guideline */
        return $this->request('GET', $this->portalPath($orgId, "guidelines/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     title?: string,
     *     description?: string|null,
     *     organization_target_entities?: array<value-of<\Enlivy\Enums\Organization\EntityManifest>
     *         |\Enlivy\Enums\Organization\EntityManifest>|null,
     *     content?: string|null,
     *     locale?: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): Guideline
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Guideline */
        return $this->request('PUT', $this->portalPath($orgId, "guidelines/{$this->segment($id)}"), $params, $opts);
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

        return $this->requestCollection('GET', $this->portalPath($orgId, "guidelines/{$this->segment($id)}/revisions"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function retrieveRevision(string $id, string $revisionId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->portalPath($orgId, "guidelines/{$this->segment($id)}/revisions/{$this->segment($revisionId)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{layout?: 'standard', organization_id?: string|null} $params */
    public function download(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->portalPath($orgId, "guidelines/{$this->segment($id)}/download"), $params, $opts);
    }
}
