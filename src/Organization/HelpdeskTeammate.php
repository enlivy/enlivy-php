<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_user_id
 * @property string|null $display_name
 * @property string|null $timezone
 * @property string $name
 * @property bool $is_available
 * @property string|null $away_until
 * @property bool $is_present
 * @property bool $away_reassign_enabled
 * @property int|null $max_active_conversations
 * @property EnlivyObject|array|null $notification_preferences
 * @property EnlivyObject|array{} $effective_notification_preferences
 * @property EnlivyObject|array{}|null $schedule
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_user
 * @property (EnlivyObject&object{data: mixed})|null $owned_inboxes
 */
class HelpdeskTeammate extends ApiResource
{
    public const ?string OBJECT_NAME = 'helpdesk_teammate';
}
