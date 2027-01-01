<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property string|null $description
 * @property string|null $scope
 * @property string $entity_type
 * @property EnlivyObject|array $configuration
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization
 */
class ReusableContent extends ApiResource
{
    public const ?string OBJECT_NAME = 'reusable_content';
}
