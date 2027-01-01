<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_project_id
 * @property string|null $organization_owner_user_id
 * @property string $title
 * @property string|null $description
 * @property array|null $organization_target_entities
 * @property string|null $content
 * @property string $locale
 * @property string|null $deleted_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_by_user_id
 * @property array|null $access
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_owner_user
 * @property (EnlivyObject&object{data: mixed})|null $organization_project
 * @property mixed $tag_ids
 */
class Guideline extends ApiResource
{
    public const ?string OBJECT_NAME = 'guideline';
}
