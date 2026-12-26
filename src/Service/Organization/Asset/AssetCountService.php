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
 */
class AssetCountService extends AbstractService
{
    use HasEventTrails;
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

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AssetCount
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetCount */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function create(array $params, ?RequestOptions $opts = null): AssetCount
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetCount */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * An approved count takes only its signed list, once, as `source_file_name`.
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): AssetCount
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetCount */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * What is missing leaves by movements that name the count.
     */
    public function approve(string $id, array $params = [], ?RequestOptions $opts = null): AssetCount
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetCount */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/approve"), $params, $opts);
    }

    /**
     * The VAT to adjust on missing goods. Writes nothing.
     */
    public function shortageVat(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}/shortage-vat"), $params, $opts, EnlivyObject::class);
    }
}
