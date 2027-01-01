<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Accounting;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\AccountingAsset;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * The register of what the books hold: fixed assets, low-value items and goods, each row over a lot of `assets`.
 */
class AccountingAssetService extends AbstractService
{
    use HasEventTrails;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'accounting/assets';
    protected const ?string RESOURCE_CLASS = AccountingAsset::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_accounting_account',
        'organization_accounting_spread',
        'organization_asset',
        'organization_accounting_spread.releases',
    ];

    public const array LIST_INCLUDES = [
        'organization',
        'organization_accounting_account',
        'organization_accounting_spread',
        'organization_asset',
    ];

    public const array AVAILABLE_FILTERS = [
        'kind',
        'class_code',
        'disposed',
        'on',
    ];

    /**
     * `on` reads the register as it stood on a day.
     *
     * @param array{
     *     ids?: string|array<string>,
     *     kind?: 'fixed_asset'|'low_value_item'|'goods_for_resale'|\Enlivy\Enums\Accounting\AssetBookKinds,
     *     class_code?: string,
     *     disposed?: bool,
     *     on?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::LIST_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<AccountingAsset>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingAsset> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     on?: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AccountingAsset
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingAsset */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * A fixed asset takes its `depreciation` in the same call.
     *
     * @param array{
     *     organization_asset_id: string,
     *     kind: 'fixed_asset'|'low_value_item',
     *     organization_accounting_account_id: string,
     *     initial_value: int|float|string,
     *     class_code?: string|null,
     *     put_in_use_on?: string|null,
     *     brought_in_on?: string|null,
     *     depreciation?: array{months: int, previously_released_amount?: int|float|string}|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `class_code` is required when `kind` is `fixed_asset`, and refused otherwise
     * - `put_in_use_on` is required with `depreciation`, and refused when `kind` is `goods_for_resale`
     * - `kind` is a `low_value_item` or a `fixed_asset`: goods are held by their acquisition
     * - `brought_in_on` is refused for an asset bought with a recorded bill
     * - `depreciation` is refused unless `kind` is `fixed_asset`
     */
    public function create(array $params, ?RequestOptions $opts = null): AccountingAsset
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingAsset */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     kind?: 'fixed_asset'|'low_value_item'|'goods_for_resale'|\Enlivy\Enums\Accounting\AssetBookKinds,
     *     class_code?: string|null,
     *     organization_accounting_account_id?: string,
     *     put_in_use_on?: string|null,
     *     initial_value?: int|float|string,
     *     brought_in_on?: string|null,
     *     depreciation?: array{months: int, previously_released_amount?: int|float|string}|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `class_code` is required for a `fixed_asset` that holds none, and refused unless `kind` is `fixed_asset`
     * - `put_in_use_on` is required with `depreciation`, and refused when `kind` is `goods_for_resale`
     * - `brought_in_on` is refused for an asset bought with a recorded bill
     * - `depreciation` is refused unless `kind` is `fixed_asset`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): AccountingAsset
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingAsset */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Hold the goods a receipt brought in, each lot at the value sent in `values`.
     *
     * @param array{
     *     organization_asset_movement_id: string,
     *     values: array<array{organization_asset_id: string, initial_value: int|float|string}>,
     *     include?: string|array<value-of<self::LIST_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<AccountingAsset>
     */
    public function createFromMovement(array $params, ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingAsset> */
        return $this->requestCollection('POST', $this->orgPath($orgId, self::RESOURCE . '/from-movement'), $params, $opts);
    }

    /**
     * Takes the filters of `list()`. Answers `on`, `by_kind` and `by_currency`.
     *
     * @param array{
     *     kind?: 'fixed_asset'|'low_value_item'|'goods_for_resale'|\Enlivy\Enums\Accounting\AssetBookKinds,
     *     class_code?: string,
     *     disposed?: bool,
     *     on?: string,
     *     organization_id?: string|null,
     * } $params
     */
    public function totals(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/analytics/totals'), $params, $opts, EnlivyObject::class);
    }
}
