<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\CashRegister;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\CashRegisterZReport;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasDownload;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRecordRestore;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type TaxFields array{
 *     organization_tax_class_id: string,
 *     organization_tax_rate_id?: string|null,
 *     rate: int|float|string,
 *     taxable_amount: int|float|string,
 *     amount: int|float|string,
 * }
 * @method CashRegisterZReport restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class CashRegisterZReportService extends AbstractService
{
    use HasEventTrails;
    /** @use HasDownload<array{organization_id?: string|null}> */
    use HasDownload;
    use HasRecordRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'cash-registers/z-reports';
    protected const ?string RESOURCE_CLASS = CashRegisterZReport::class;

    public const array AVAILABLE_INCLUDES = [
        'taxes',
        'lines',
        'organization_cash_register',
        'created_by_user',
        'deleted_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_cash_register_id',
        'issued_at_from',
        'issued_at_to',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     deleted?: -1|0|1,
     *     organization_cash_register_id?: string,
     *     issued_at_from?: string,
     *     issued_at_to?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<CashRegisterZReport>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<CashRegisterZReport> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): CashRegisterZReport
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var CashRegisterZReport */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_cash_register_id: string,
     *     number: int,
     *     issued_at: string,
     *     receipt_count: int,
     *     taxes: array<TaxFields>,
     *     cash_total: int|float|string,
     *     card_total: int|float|string,
     *     currency?: string,
     *     other_total?: int|float|string,
     *     lines?: array<array{organization_product_id: string, quantity: int|float|string}>,
     *     source_file_name?: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `currency` is the currency the country of the organization files in
     */
    public function create(array $params, ?RequestOptions $opts = null): CashRegisterZReport
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var CashRegisterZReport */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * The `taxes` and `lines` sent replace all of its own.
     *
     * @param array{
     *     organization_cash_register_id?: string,
     *     number?: int,
     *     issued_at?: string,
     *     receipt_count?: int,
     *     currency?: string,
     *     taxes?: array<TaxFields>,
     *     cash_total?: int|float|string,
     *     card_total?: int|float|string,
     *     other_total?: int|float|string,
     *     lines?: array<array{organization_product_id: string, quantity: int|float|string}>,
     *     source_file_name?: string,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `taxes` and `lines`: what you send takes the place of every stored row, so send them all
     * In some cases:
     * - `currency` is the currency the country of the organization files in
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): CashRegisterZReport
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var CashRegisterZReport */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
