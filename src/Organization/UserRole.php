<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $parent_organization_user_role_id
 * @property string $name
 * @property string $alias
 * @property string|null $description
 * @property bool $can_be_invoicing
 * @property bool $can_be_invoiced
 * @property bool $is_business_entity
 * @property bool $can_use_backoffice
 * @property bool $has_full_backoffice_access
 * @property bool $can_be_payrolled
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property mixed $tag_ids
 * @property (EnlivyObject&object{data: mixed})|null $user_role
 */
class UserRole extends ApiResource
{
    public const ?string OBJECT_NAME = 'user_role';
}
