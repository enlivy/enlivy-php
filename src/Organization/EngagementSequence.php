<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_engagement_list_id
 * @property string $name
 * @property string $status
 * @property bool $stops_on_reply
 * @property string|null $created_by_user_id
 * @property string|null $deleted_by_user_id
 * @property string $created_at
 * @property string $updated_at
 * @property string|null $deleted_at
 */
class EngagementSequence extends ApiResource
{
    public const ?string OBJECT_NAME = 'engagement_sequence';
}
