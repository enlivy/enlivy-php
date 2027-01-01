<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property EnlivyObject|array{}|null $welcome_title_lang_map
 * @property EnlivyObject|array{}|null $welcome_description_lang_map
 * @property EnlivyObject|array{}|null $success_title_lang_map
 * @property EnlivyObject|array{}|null $success_description_lang_map
 * @property EnlivyObject|array{}|null $out_of_office_message_lang_map
 * @property EnlivyObject|array{}|null $sender_name_lang_map
 * @property int $close_after_resolved_days
 * @property int|null $inactivity_reminder_days
 * @property int|null $auto_resolve_after_days
 * @property int|null $reply_target_hours
 * @property int|null $reply_target_urgent_hours
 * @property int|null $reply_target_high_hours
 * @property string $reply_target_clock
 * @property string|null $timezone
 * @property EnlivyObject|array{}|null $working_hours
 * @property EnlivyObject|array|null $notification_preferences
 * @property int|null $visitor_event_retention_days
 * @property int|null $visitor_retention_days
 * @property EnlivyObject|array{}|null $inactivity_reminder_message_lang_map
 * @property EnlivyObject|array{}|null $auto_resolved_message_lang_map
 * @property EnlivyObject|array{}|null $inbox_defaults
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization
 */
class HelpdeskSettings extends ApiResource
{
    public const ?string OBJECT_NAME = 'helpdesk_settings';
}
