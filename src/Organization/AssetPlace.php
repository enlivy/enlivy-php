<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $parent_organization_asset_place_id
 * @property string|null $code
 * @property string $name
 * @property string|null $country_code
 * @property string|null $address_line_1
 * @property string|null $address_line_2
 * @property string|null $address_city
 * @property string|null $address_county
 * @property string|null $address_state
 * @property string|null $address_zip_code
 * @property string|null $responsible_organization_user_id
 * @property string|null $created_by_user_id
 * @property string|null $deleted_by_user_id
 * @property string $created_at
 * @property string $updated_at
 * @property string|null $deleted_at
 */
class AssetPlace extends ApiResource
{
    public const ?string OBJECT_NAME = 'asset_place';
}
