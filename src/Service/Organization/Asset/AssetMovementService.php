<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Asset;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\AssetMovement;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasDownload;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * The papers that bring things in, move them between places and people, and take them out.
 */
class AssetMovementService extends AbstractService
{
    use HasEventTrails;
    use HasDownload;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'assets/movements';
    protected const ?string RESOURCE_CLASS = AssetMovement::class;

    public const array AVAILABLE_INCLUDES = [
        'lines',
        'from_organization_asset_place',
        'to_organization_asset_place',
        'from_organization_user',
        'to_organization_user',
        'created_by_user',
        'lines.organization_asset',
    ];

    public const array CREATE_INCLUDES = [
        'lines',
        'from_organization_asset_place',
        'to_organization_asset_place',
        'from_organization_user',
        'to_organization_user',
        'created_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'moved_on_from',
        'moved_on_to',
        'kind',
        'disposal_kind',
        'organization_asset_id',
        'organization_asset_place_id',
        'organization_user_id',
    ];

    /**
     * @return Collection<AssetMovement>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<AssetMovement> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AssetMovement
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetMovement */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function create(array $params, ?RequestOptions $opts = null): AssetMovement
    {
        $this->validateIncludes($params, self::CREATE_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetMovement */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Sales of goods no paper took out yet, and credit notes no paper brought back, issued between
     * `issued_at_from` and `issued_at_to`.
     */
    public function pending(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/pending'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Write what `pending()` lists, one or more papers a document, a bounded number a call. A document refused is in
     * `results` with why and waits again: repeat while `remaining` and `succeeded` are both above zero.
     */
    public function createFromDocuments(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/from-documents'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Record the paper the holder signed, named by `source_file_name`.
     */
    public function acknowledge(string $id, array $params, ?RequestOptions $opts = null): AssetMovement
    {
        $this->validateIncludes($params, self::CREATE_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetMovement */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/acknowledge"), $params, $opts);
    }
}
