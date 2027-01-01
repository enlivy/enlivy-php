<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $grantee_type
 * @property string|null $grantee_id
 * @property string|null $organization_project_id
 * @property string|null $organization_resource_bundle_id
 * @property string $resource_type
 * @property string|null $resource_id
 * @property list<string> $abilities
 * @property EnlivyObject|array{}|null $settings
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $grantee_person
 * @property (EnlivyObject&object{data: mixed})|null $grantee_project_role
 * @property (EnlivyObject&object{data: mixed})|null $grantee_user_role
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_project
 * @property (EnlivyObject&object{data: mixed})|null $organization_resource_bundle
 */
class AccessGrant extends ApiResource
{
    public const ?string OBJECT_NAME = 'access_grant';
}
