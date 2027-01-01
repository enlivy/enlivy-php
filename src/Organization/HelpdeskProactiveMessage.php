<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_helpdesk_inbox_id
 * @property string|null $sender_organization_helpdesk_teammate_id
 * @property string $name
 * @property EnlivyObject|array{} $message_lang_map
 * @property array|null $conditions
 * @property int $delay_seconds
 * @property int $cooldown_hours
 * @property bool $is_active
 * @property bool $is_online_required
 * @property bool $is_identity_required
 * @property bool $is_business_hours_only
 * @property int $order
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $inbox
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $sender_teammate
 */
class HelpdeskProactiveMessage extends ApiResource
{
    public const ?string OBJECT_NAME = 'helpdesk_proactive_message';
}
