<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Project;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Project;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasTagging;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class ProjectService extends AbstractService
{
    use HasRestore;
    use HasTagging;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'projects';
    protected const ?string RESOURCE_CLASS = Project::class;

    public const array AVAILABLE_INCLUDES = [
        'deleted_by_user',
        'organization',
        'tag_ids',
        'resource_bundles',
        'resource_bundle_attachments',
        'branding_logo_file',
        'branding_icon_file',
    ];

    public const array AVAILABLE_FILTERS = [
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
        'title',
        'description',
    ];

    /**
     * @param array{
     *     title?: string,
     *     description?: string,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both ends of a range, or neither: one alone is refused. They are `created_at_from` and `created_at_to`,
     *   `updated_at_from` and `updated_at_to`
     * @return Collection<Project>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Project> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Project
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Project */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     title_lang_map: array<string, mixed>,
     *     description_lang_map: array<string, mixed>,
     *     branding_name?: string|null,
     *     branding_logo_organization_file_id?: string|null,
     *     branding_icon_organization_file_id?: string|null,
     *     default_organization_prospect_stage_id?: string|null,
     *     default_inbound_organization_prospect_stage_id?: string|null,
     *     locale?: string,
     *     locale_list?: array<string>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `locale` is required with `locale_list`, and one of `locale_list`
     * - `locale_list` is required with `locale`
     */
    public function create(array $params, ?RequestOptions $opts = null): Project
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Project */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     title_lang_map?: array<string, mixed>,
     *     description_lang_map?: array<string, mixed>,
     *     branding_name?: string|null,
     *     branding_logo_organization_file_id?: string|null,
     *     branding_icon_organization_file_id?: string|null,
     *     default_organization_prospect_stage_id?: string|null,
     *     default_inbound_organization_prospect_stage_id?: string|null,
     *     custom_inbound_success_title_lang_map?: array<string, mixed>|null,
     *     custom_inbound_success_message_lang_map?: array<string, mixed>|null,
     *     custom_inbound_success_actions?: array<array{
     *         label_lang_map: array<string, mixed>,
     *         url: string,
     *         style?: 'primary'|'secondary'|'outline'|\Enlivy\Enums\Organization\ButtonStyles|null,
     *     }>|null,
     *     locale?: string,
     *     locale_list?: array<string>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `custom_inbound_success_actions`: what you send takes the place of every stored row, so send them all
     * In some cases:
     * - `locale_list` is required with `locale`
     * - `locale` is one of `locale_list`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): Project
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Project */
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
