<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property EnlivyObject|array{} $title_lang_map
 * @property EnlivyObject|array{} $description_lang_map
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization
 */
class ResourceBundle extends ApiResource
{
    public const ?string OBJECT_NAME = 'resource_bundle';
}
