<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_asset_id
 * @property string $purpose
 * @property string $effective_from
 * @property string|null $effective_to
 * @property string|null $created_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $created_by_user
 */
class AssetPurpose extends ApiResource
{
    public const ?string OBJECT_NAME = 'asset_purpose';
}
