<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $audience
 * @property EnlivyObject|array{} $name_lang_map
 * @property EnlivyObject|array{}|null $public_name_lang_map
 * @property EnlivyObject|array{}|null $description_lang_map
 * @property string $match
 * @property string|null $created_by_user_id
 * @property string|null $deleted_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $created_by_user
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $rules
 */
class EngagementList extends ApiResource
{
    public const ?string OBJECT_NAME = 'engagement_list';
}
