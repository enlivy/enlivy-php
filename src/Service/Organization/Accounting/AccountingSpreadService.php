<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Accounting;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\AccountingSpread;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * An amount released month by month: depreciation, prepaid expenses, deferred income.
 */
class AccountingSpreadService extends AbstractService
{
    use HasEventTrails;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'accounting/spreads';
    protected const ?string RESOURCE_CLASS = AccountingSpread::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_accounting_asset',
        'organization_accounting_entry_line',
        'release_organization_accounting_account',
        'held_organization_accounting_account',
        'releases',
    ];

    public const array LIST_INCLUDES = [
        'organization',
        'organization_accounting_asset',
        'organization_accounting_entry_line',
        'release_organization_accounting_account',
        'held_organization_accounting_account',
    ];

    public const array AVAILABLE_FILTERS = [
        'kind',
        'organization_accounting_entry_line_id',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     kind?: 'depreciation'|'prepaid_expense'|'deferred_income'|\Enlivy\Enums\Accounting\SpreadKinds,
     *     organization_accounting_entry_line_id?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::LIST_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<AccountingSpread>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AccountingSpread> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AccountingSpread
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingSpread */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     kind: 'prepaid_expense'|'deferred_income'|\Enlivy\Enums\Accounting\SpreadKinds,
     *     organization_accounting_entry_line_id: string,
     *     release_organization_accounting_account_id: string,
     *     amount: int|float|string,
     *     first_month: string,
     *     months: int,
     *     stopped_after?: string|null,
     *     description?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(array $params, ?RequestOptions $opts = null): AccountingSpread
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingSpread */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     release_organization_accounting_account_id?: string,
     *     amount?: int|float|string,
     *     first_month?: string,
     *     months?: int,
     *     stopped_after?: string|null,
     *     description?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): AccountingSpread
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingSpread */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
