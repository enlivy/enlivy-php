<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Asset;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Asset;
use Enlivy\Organization\AssetPurpose;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Util\RequestOptions;

/**
 * The things an organization keeps, one record a lot. Quantities change only by `assetMovements`.
 *
 * @method Asset restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class AssetService extends AbstractService
{
    use HasEventTrails;
    use HasRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'assets';
    protected const ?string RESOURCE_CLASS = Asset::class;

    public const array AVAILABLE_INCLUDES = [
        'organization_asset_type',
        'purposes',
        'organization_invoice',
        'organization_invoice_line_item',
        'created_by_user',
        'deleted_by_user',
    ];

    public const array PURPOSE_INCLUDES = [
        'created_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_asset_place_id',
        'organization_user_id',
        'organization_asset_type_id',
        'category',
        'purpose',
        'on',
        'organization_invoice_id',
        'has_inventory_number',
        'has_holder',
        'disposed',
    ];

    /**
     * `on` reads what was held on a day.
     *
     * @return Collection<Asset>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Asset> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Asset
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Asset */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    /**
     * Its receipt is written with it: `quantity`, `moved_on` and where it went.
     */
    public function create(array $params, ?RequestOptions $opts = null): Asset
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Asset */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function update(string $id, array $params, ?RequestOptions $opts = null): Asset
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Asset */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    /**
     * Only a lot its receipt alone ever moved.
     */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * What it was for, span by span.
     *
     * @return Collection<AssetPurpose>
     */
    public function purposes(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::PURPOSE_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AssetPurpose> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/purposes"), $params, $opts, AssetPurpose::class);
    }

    /**
     * The purpose before it ends the day before `effective_from`.
     */
    public function createPurpose(string $id, array $params, ?RequestOptions $opts = null): AssetPurpose
    {
        $this->validateIncludes($params, self::PURPOSE_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetPurpose */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/purposes"), $params, $opts, AssetPurpose::class);
    }
}
