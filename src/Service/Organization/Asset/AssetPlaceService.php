<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Asset;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\AssetPlace;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRecordRestore;
use Enlivy\Util\RequestOptions;

/** @method AssetPlace restore(string $id, array $params = [], ?RequestOptions $opts = null) */
class AssetPlaceService extends AbstractService
{
    use HasEventTrails;
    use HasRecordRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'assets/places';
    protected const ?string RESOURCE_CLASS = AssetPlace::class;

    public const array AVAILABLE_INCLUDES = [
        'parent_organization_asset_place',
        'responsible_organization_user',
        'created_by_user',
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'parent_organization_asset_place_id',
        'responsible_organization_user_id',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     deleted?: -1|0|1,
     *     parent_organization_asset_place_id?: string,
     *     responsible_organization_user_id?: string,
     *     q_in?: array<string>,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<AssetPlace>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AssetPlace> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AssetPlace
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetPlace */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     name: string,
     *     parent_organization_asset_place_id?: string|null,
     *     code?: string|null,
     *     country_code?: string|null,
     *     address_line_1?: string|null,
     *     address_line_2?: string|null,
     *     address_city?: string|null,
     *     address_county?: string|null,
     *     address_state?: string|null,
     *     address_zip_code?: string|null,
     *     responsible_organization_user_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(array $params, ?RequestOptions $opts = null): AssetPlace
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetPlace */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     parent_organization_asset_place_id?: string|null,
     *     code?: string|null,
     *     name?: string,
     *     country_code?: string|null,
     *     address_line_1?: string|null,
     *     address_line_2?: string|null,
     *     address_city?: string|null,
     *     address_county?: string|null,
     *     address_state?: string|null,
     *     address_zip_code?: string|null,
     *     responsible_organization_user_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): AssetPlace
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetPlace */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
