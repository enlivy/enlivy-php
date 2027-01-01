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
 * @property string $kind
 * @property string $moved_on
 * @property string|null $from_organization_asset_place_id
 * @property string|null $to_organization_asset_place_id
 * @property string|null $from_organization_user_id
 * @property string|null $to_organization_user_id
 * @property string|null $from_holder_name
 * @property string|null $to_holder_name
 * @property string|null $disposal_kind
 * @property string|null $reference_document_number
 * @property string|null $description
 * @property string|null $expected_return_date
 * @property string|null $content
 * @property string|null $content_hash
 * @property string|null $acknowledgment_method
 * @property string|null $acknowledged_at
 * @property string|null $acknowledged_by_organization_user_id
 * @property string|null $acknowledgment_recorded_by_user_id
 * @property string|null $declined_at
 * @property string|null $declined_by_organization_user_id
 * @property bool $has_signed_document
 * @property string|null $organization_asset_count_id
 * @property string|null $created_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $created_by_user
 * @property (EnlivyObject&object{data: mixed})|null $from_organization_asset_place
 * @property (EnlivyObject&object{data: mixed})|null $from_organization_user
 * @property (EnlivyObject&object{data: mixed})|null $lines
 * @property (EnlivyObject&object{data: mixed})|null $to_organization_asset_place
 * @property (EnlivyObject&object{data: mixed})|null $to_organization_user
 */
class AssetMovement extends ApiResource
{
    public const ?string OBJECT_NAME = 'asset_movement';
}
