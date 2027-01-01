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
use Enlivy\Service\Concern\HasRecordRestore;
use Enlivy\Util\RequestOptions;

/**
 * The things an organization keeps, one record a lot. Quantities change only by `assetMovements`.
 *
 * @method Asset restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class AssetService extends AbstractService
{
    use HasEventTrails;
    use HasRecordRestore;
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
     * @param array{
     *     ids?: string|array<string>,
     *     deleted?: -1|0|1,
     *     organization_asset_place_id?: string,
     *     organization_user_id?: string,
     *     organization_asset_type_id?: string,
     *     category?: 'land'|'building'|'building_improvement'|'plant_and_machinery'|'vehicle'|'computer_equipment'
     *         |'furniture_and_equipment'|'software'|'intangible_right'|'other'|'supplies'|'goods_for_resale'
     *         |\Enlivy\Enums\Asset\AssetCategories,
     *     purpose?: 'own_use'|'rental'|'investment'|'sale'|\Enlivy\Enums\Asset\AssetPurposes,
     *     on?: string,
     *     organization_invoice_id?: string,
     *     has_inventory_number?: bool,
     *     has_holder?: bool,
     *     disposed?: bool,
     *     q_in?: array<string>,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `organization_asset_place_id` is refused with `organization_user_id`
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

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Asset
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Asset */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * Its receipt is written with it: `quantity`, `moved_on` and where it went.
     *
     * @param array{
     *     organization_asset_type_id: string,
     *     moved_on: string,
     *     description?: string|null,
     *     inventory_number?: string|null,
     *     serial_number?: string|null,
     *     acquired_on?: string|null,
     *     organization_invoice_id?: string|null,
     *     organization_invoice_line_item_id?: string|null,
     *     quantity?: int|float|string|null,
     *     to_organization_asset_place_id?: string|null,
     *     to_organization_user_id?: string|null,
     *     expected_return_date?: string|null,
     *     reference_document_number?: string|null,
     *     purpose?: 'own_use'|'rental'|'investment'|'sale'|\Enlivy\Enums\Asset\AssetPurposes|null,
     *     organization_asset_count_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `quantity` is required without `organization_invoice_line_item_id`
     * - `to_organization_asset_place_id` is required without `to_organization_user_id`, and refused with
     *   `to_organization_user_id`
     * - `to_organization_user_id` is required without `to_organization_asset_place_id`
     * - `serial_number` is taken for a quantity of 1
     * - `expected_return_date` is refused with `to_organization_asset_place_id`
     */
    public function create(array $params, ?RequestOptions $opts = null): Asset
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Asset */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     organization_asset_type_id?: string,
     *     description?: string|null,
     *     inventory_number?: string|null,
     *     serial_number?: string|null,
     *     acquired_on?: string,
     *     organization_invoice_id?: string|null,
     *     organization_invoice_line_item_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `serial_number` is taken for a quantity of 1
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): Asset
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Asset */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * Only a lot its receipt alone ever moved.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * What it was for, span by span.
     *
     * @param array{include?: string|array<value-of<self::PURPOSE_INCLUDES>>, organization_id?: string|null} $params
     * @return Collection<AssetPurpose>
     */
    public function purposes(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::PURPOSE_INCLUDES);
        $this->validateFilters($params, []);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AssetPurpose> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/purposes"), $params, $opts, AssetPurpose::class);
    }

    /**
     * The purpose before it ends the day before `effective_from`.
     *
     * @param array{
     *     purpose: 'own_use'|'rental'|'investment'|'sale'|\Enlivy\Enums\Asset\AssetPurposes,
     *     effective_from: string,
     *     include?: string|array<value-of<self::PURPOSE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function createPurpose(string $id, array $params, ?RequestOptions $opts = null): AssetPurpose
    {
        $this->validateIncludes($params, self::PURPOSE_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetPurpose */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/purposes"), $params, $opts, AssetPurpose::class);
    }
}
