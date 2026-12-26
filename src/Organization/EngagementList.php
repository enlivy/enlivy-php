<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $audience
 * @property EnlivyObject $name_lang_map
 * @property EnlivyObject|null $public_name_lang_map
 * @property EnlivyObject|null $description_lang_map
 * @property string $match
 * @property string|null $created_by_user_id
 * @property string|null $deleted_by_user_id
 * @property string $created_at
 * @property string $updated_at
 * @property string|null $deleted_at
 */
class EngagementList extends ApiResource
{
    public const ?string OBJECT_NAME = 'engagement_list';
}
