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
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Util\RequestOptions;

/**
 * @method CashRegisterZReport restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class CashRegisterZReportService extends AbstractService
{
    use HasEventTrails;
    use HasDownload;
    use HasRestore;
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

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): CashRegisterZReport
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var CashRegisterZReport */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function create(array $params, ?RequestOptions $opts = null): CashRegisterZReport
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var CashRegisterZReport */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * The `taxes` and `lines` sent replace all of its own.
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): CashRegisterZReport
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var CashRegisterZReport */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts, EnlivyObject::class);
    }
}
