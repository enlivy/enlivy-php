<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_resource_bundle_id
 * @property string|null $organization_project_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization_project
 * @property (EnlivyObject&object{data: mixed})|null $organization_resource_bundle
 */
class ResourceBundleAttachment extends ApiResource
{
    public const ?string OBJECT_NAME = 'resource_bundle_attachment';
}
