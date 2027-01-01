<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_task_id
 * @property string $organization_user_id
 * @property string $role
 * @property string $source
 * @property bool $notifications_enabled
 * @property string|null $assigned_by_organization_user_id
 * @property string|null $assigned_at
 * @property string|null $snoozed_until
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $assigned_by_organization_user
 * @property (EnlivyObject&object{data: mixed})|null $organization_user
 */
class TaskParticipant extends ApiResource
{
    public const ?string OBJECT_NAME = 'task_participant';
}
