<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Accounting;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\AccountingAssetCost;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * The cost rows of a goods lot in the register: its exits, returns and price changes, by day.
 */
class AccountingAssetCostService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = AccountingAssetCost::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_accounting_asset',
    ];

    public const array AVAILABLE_FILTERS = [];

    /**
     * @param array{
     *     limit?: int,
     *     page?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<AccountingAssetCost>
     */
    public function list(string $accountingAssetId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingAssetCost> */
        return $this->requestCollection('GET', $this->orgPath($orgId, "accounting/assets/{$this->segment($accountingAssetId)}/costs"), $params, $opts);
    }

    /**
     * Record a later change of the price from the received document that states it.
     *
     * @param array{
     *     amount: int|float|string,
     *     organization_invoice_id: string,
     *     organization_invoice_line_item_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(string $accountingAssetId, array $params, ?RequestOptions $opts = null): AccountingAssetCost
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingAssetCost */
        return $this->request('POST', $this->orgPath($orgId, "accounting/assets/{$this->segment($accountingAssetId)}/costs"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function delete(string $accountingAssetId, string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, "accounting/assets/{$this->segment($accountingAssetId)}/costs/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
