<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string|null $unique_id
 * @property string $organization_id
 * @property string $organization_project_id
 * @property string $organization_user_id
 * @property string|null $organization_project_role_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_project
 * @property (EnlivyObject&object{data: mixed})|null $organization_project_role
 * @property (EnlivyObject&object{data: mixed})|null $organization_user
 */
class ProjectMember extends ApiResource
{
    public const ?string OBJECT_NAME = 'project_member';
}
