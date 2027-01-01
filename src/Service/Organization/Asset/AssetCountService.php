<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Asset;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\AssetCount;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasDownload;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * A count of what one place or one person holds on a day.
 *
 * @phpstan-type LineFields array{
 *     organization_asset_id: string,
 *     counted_quantity: int|float|string,
 *     description?: string|null,
 * }
 */
class AssetCountService extends AbstractService
{
    use HasEventTrails;
    /** @use HasDownload<array{organization_id?: string|null}> */
    use HasDownload;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'assets/counts';
    protected const ?string RESOURCE_CLASS = AssetCount::class;

    public const array AVAILABLE_INCLUDES = [
        'lines',
        'organization_asset_place',
        'holder_organization_user',
        'movements',
        'approved_by_user',
        'created_by_user',
        'book_quantities',
        'lines.organization_asset',
    ];

    public const array LIST_INCLUDES = [
        'lines',
        'organization_asset_place',
        'holder_organization_user',
        'movements',
        'approved_by_user',
        'created_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'counted_on_from',
        'counted_on_to',
        'organization_asset_place_id',
        'holder_organization_user_id',
        'approved',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     counted_on_from?: string,
     *     counted_on_to?: string,
     *     organization_asset_place_id?: string,
     *     holder_organization_user_id?: string,
     *     approved?: bool,
     *     limit?: int,
     *     page?: int,
     *     include?: string|array<value-of<self::LIST_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<AssetCount>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AssetCount> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AssetCount
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetCount */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     counted_on: string,
     *     organization_asset_place_id?: string|null,
     *     holder_organization_user_id?: string|null,
     *     decision_document_number?: string|null,
     *     description?: string|null,
     *     lines?: array<LineFields>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `organization_asset_place_id` is required without `holder_organization_user_id`, and refused with
     *   `holder_organization_user_id`
     * - `holder_organization_user_id` is required without `organization_asset_place_id`
     */
    public function create(array $params, ?RequestOptions $opts = null): AssetCount
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetCount */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * An approved count takes only its signed list, once, as `source_file_name`.
     *
     * @param array{
     *     organization_asset_place_id?: string|null,
     *     holder_organization_user_id?: string|null,
     *     counted_on?: string,
     *     decision_document_number?: string|null,
     *     description?: string|null,
     *     lines?: array<LineFields>,
     *     source_file_name?: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `lines`: what you send takes the place of every stored row, so send them all
     * In some cases:
     * - `organization_asset_place_id` is refused with `holder_organization_user_id`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): AssetCount
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetCount */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * What is missing leaves by movements that name the count.
     *
     * @param array{
     *     goods_shortage_disposal_kind?: 'lost'|'sold',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function approve(string $id, array $params = [], ?RequestOptions $opts = null): AssetCount
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetCount */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/approve"), $params, $opts);
    }

    /**
     * The VAT to adjust on missing goods. Writes nothing.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function shortageVat(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/shortage-vat"), $params, $opts, EnlivyObject::class);
    }
}
