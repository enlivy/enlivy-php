<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property int $number_year
 * @property int $number
 * @property string $display_number
 * @property string|null $organization_asset_place_id
 * @property string|null $holder_organization_user_id
 * @property string $counted_on
 * @property string|null $decision_document_number
 * @property string|null $description
 * @property string|null $approved_at
 * @property string|null $approved_by_user_id
 * @property bool $has_signed_document
 * @property string|null $created_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property EnlivyObject|null $lines
 * @property array|null $book_quantities
 * @property (EnlivyObject&object{data: mixed})|null $approved_by_user
 * @property (EnlivyObject&object{data: mixed})|null $created_by_user
 * @property (EnlivyObject&object{data: mixed})|null $holder_organization_user
 * @property (EnlivyObject&object{data: mixed})|null $movements
 * @property (EnlivyObject&object{data: mixed})|null $organization_asset_place
 */
class AssetCount extends ApiResource
{
    public const ?string OBJECT_NAME = 'asset_count';
}
