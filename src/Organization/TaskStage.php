<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property EnlivyObject|array{}|null $title_lang_map
 * @property EnlivyObject|array{}|null $description_lang_map
 * @property string $stage_type
 * @property string|null $rgba_color_code
 * @property int $order
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 */
class TaskStage extends ApiResource
{
    public const ?string OBJECT_NAME = 'task_stage';
}
