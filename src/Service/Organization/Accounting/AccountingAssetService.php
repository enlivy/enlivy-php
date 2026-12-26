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

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AccountingAsset
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingAsset */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    /**
     * A fixed asset takes its `depreciation` in the same call.
     */
    public function create(array $params, ?RequestOptions $opts = null): AccountingAsset
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingAsset */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function update(string $id, array $params, ?RequestOptions $opts = null): AccountingAsset
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AccountingAsset */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Hold the goods a receipt brought in, each lot at the value sent in `values`.
     *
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
     */
    public function totals(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/analytics/totals'), $params, $opts, EnlivyObject::class);
    }
}
