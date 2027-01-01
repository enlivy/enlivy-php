<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_engagement_list_id
 * @property string $name
 * @property string $status
 * @property bool $stops_on_reply
 * @property string|null $created_by_user_id
 * @property string|null $deleted_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $created_by_user
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $list
 * @property mixed $reply_readiness
 * @property mixed $stats
 * @property (EnlivyObject&object{data: mixed})|null $steps
 */
class EngagementSequence extends ApiResource
{
    public const ?string OBJECT_NAME = 'engagement_sequence';
}
