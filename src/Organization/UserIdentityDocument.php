<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_user_id
 * @property string $kind
 * @property string $country_code
 * @property EnlivyObject|array $information
 * @property string|null $issued_on
 * @property string|null $expiration_date
 * @property bool $is_current
 * @property bool $is_expired
 * @property bool $is_complete
 * @property string|null $created_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property (EnlivyObject&object{data: mixed})|null $organization_user
 */
class UserIdentityDocument extends ApiResource
{
    public const ?string OBJECT_NAME = 'user_identity_document';
}
