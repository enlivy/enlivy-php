<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property string $category
 * @property string $unit_code
 * @property string|null $organization_product_id
 * @property string|null $created_by_user_id
 * @property string|null $deleted_by_user_id
 * @property string $created_at
 * @property string $updated_at
 * @property string|null $deleted_at
 */
class AssetType extends ApiResource
{
    public const ?string OBJECT_NAME = 'asset_type';
}
