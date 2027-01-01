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
    /** @use HasDownload<array{organization_id?: string|null}> */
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
     * @param array{
     *     ids?: string|array<string>,
     *     moved_on_from?: string,
     *     moved_on_to?: string,
     *     kind?: 'acquisition'|'transfer'|'handover'|'return'|'disposal'|\Enlivy\Enums\Asset\AssetMovementKinds,
     *     disposal_kind?: 'sold'|'scrapped'|'lost'|'stolen'|'donated'|'consumed'|'returned_to_owner'
     *         |'returned_to_supplier'|\Enlivy\Enums\Asset\AssetDisposalKinds,
     *     organization_asset_id?: string,
     *     organization_asset_place_id?: string,
     *     organization_user_id?: string,
     *     limit?: int,
     *     page?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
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

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): AssetMovement
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetMovement */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     moved_on: string,
     *     lines: array<array{
     *         organization_asset_id?: string,
     *         organization_asset_type_id?: string,
     *         description?: string|null,
     *         purpose?: 'own_use'|'rental'|'investment'|'sale'|\Enlivy\Enums\Asset\AssetPurposes|null,
     *         quantity: int|float|string,
     *         organization_invoice_line_item_id?: string|null,
     *         returns_organization_asset_movement_line_id?: string|null,
     *     }>,
     *     from_organization_asset_place_id?: string|null,
     *     from_organization_user_id?: string|null,
     *     to_organization_asset_place_id?: string|null,
     *     to_organization_user_id?: string|null,
     *     disposal_kind?: 'sold'|'scrapped'|'lost'|'stolen'|'donated'|'consumed'|'returned_to_owner'
     *         |'returned_to_supplier'|\Enlivy\Enums\Asset\AssetDisposalKinds|null,
     *     reference_document_number?: string|null,
     *     description?: string|null,
     *     expected_return_date?: string|null,
     *     organization_invoice_id?: string|null,
     *     include?: string|array<value-of<self::CREATE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `lines.*.organization_asset_id` is required without `organization_asset_type_id`
     * - `from_organization_asset_place_id` is required without `from_organization_user_id`,
     *   `to_organization_asset_place_id` and `to_organization_user_id`, and required without
     *   `from_organization_user_id`, unless every line brings a lot in or every line gives back a sale, and refused
     *   with `from_organization_user_id`
     * - `disposal_kind` is required without `to_organization_asset_place_id` and `to_organization_user_id`
     * - `lines.*.organization_asset_type_id` is refused with `organization_asset_id`, and refused with
     *   `from_organization_asset_place_id` or `from_organization_user_id`
     * - `lines.*.description` and `lines.*.purpose` are refused when `organization_asset_type_id` is null
     * - `lines.*.returns_organization_asset_movement_line_id` is refused with `from_organization_asset_place_id` or
     *   `from_organization_user_id`, and refused with `organization_asset_type_id`
     * - `to_organization_asset_place_id` is refused with `to_organization_user_id` or `disposal_kind`
     * - `to_organization_user_id` is refused with `disposal_kind`
     * - `expected_return_date` is refused with `to_organization_asset_place_id` or `disposal_kind`
     * - `organization_invoice_id` is refused with `from_organization_asset_place_id` or `from_organization_user_id`
     */
    public function create(array $params, ?RequestOptions $opts = null): AssetMovement
    {
        $this->validateIncludes($params, self::CREATE_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetMovement */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Sales of goods no paper took out yet, and credit notes no paper brought back, issued between
     * `issued_at_from` and `issued_at_to`.
     *
     * @param array{
     *     issued_at_from: string,
     *     issued_at_to: string,
     *     organization_asset_place_id?: string,
     *     organization_id?: string|null,
     * } $params
     */
    public function pending(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/pending'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Write what `pending()` lists, one or more papers a document, a bounded number a call. A document refused is in
     * `results` with why and waits again: repeat while `remaining` and `succeeded` are both above zero.
     *
     * @param array{
     *     issued_at_from: string,
     *     issued_at_to: string,
     *     organization_asset_place_id?: string|null,
     *     organization_invoice_line_item_ids?: array<string>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `organization_asset_place_id` is required when the organization has more than one place, or none
     */
    public function createFromDocuments(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/from-documents'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Record the paper the holder signed, named by `source_file_name`.
     *
     * @param array{
     *     source_file_name: string,
     *     include?: string|array<value-of<self::CREATE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function acknowledge(string $id, array $params, ?RequestOptions $opts = null): AssetMovement
    {
        $this->validateIncludes($params, self::CREATE_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var AssetMovement */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/acknowledge"), $params, $opts);
    }
}
