<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\CashRegister;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\CashRegister;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRecordRestore;
use Enlivy\Util\RequestOptions;

/** @method CashRegister restore(string $id, array $params = [], ?RequestOptions $opts = null) */
class CashRegisterService extends AbstractService
{
    use HasEventTrails;
    use HasRecordRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'cash-registers';
    protected const ?string RESOURCE_CLASS = CashRegister::class;

    public const array AVAILABLE_INCLUDES = [
        'organization_bank_account',
        'organization_asset_place',
        'created_by_user',
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_bank_account_id',
        'organization_asset_place_id',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     deleted?: -1|0|1,
     *     organization_bank_account_id?: string,
     *     organization_asset_place_id?: string,
     *     q_in?: array<string>,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<CashRegister>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<CashRegister> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): CashRegister
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var CashRegister */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     name: string,
     *     fiscal_serial_number: string,
     *     organization_bank_account_id: string,
     *     organization_asset_place_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(array $params, ?RequestOptions $opts = null): CashRegister
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var CashRegister */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     name?: string,
     *     fiscal_serial_number?: string,
     *     organization_bank_account_id?: string,
     *     organization_asset_place_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): CashRegister
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var CashRegister */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
