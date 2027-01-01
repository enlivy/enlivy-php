<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_project_id
 * @property string|null $owner_organization_helpdesk_teammate_id
 * @property string|null $default_organization_helpdesk_teammate_id
 * @property string|null $organization_api_credential_id
 * @property string $name
 * @property string $number_prefix
 * @property int $conversation_current_number
 * @property string|null $display_name
 * @property bool $is_personal
 * @property int|null $pending_conversations_count
 * @property int|null $open_conversations_count
 * @property int|null $waiting_on_team_conversations_count
 * @property int|null $waiting_on_customer_conversations_count
 * @property EnlivyObject|array{}|null $welcome_title_lang_map
 * @property EnlivyObject|array{}|null $welcome_description_lang_map
 * @property EnlivyObject|array{}|null $success_title_lang_map
 * @property EnlivyObject|array{}|null $success_description_lang_map
 * @property EnlivyObject|array{}|null $auto_response_chat_lang_map
 * @property int|null $auto_response_chat_delay_seconds
 * @property EnlivyObject|array{}|null $auto_response_email_lang_map
 * @property EnlivyObject|array{}|null $out_of_office_message_lang_map
 * @property EnlivyObject|array{}|null $inactivity_reminder_message_lang_map
 * @property EnlivyObject|array{}|null $auto_resolved_message_lang_map
 * @property EnlivyObject|array{}|null $sender_name_lang_map
 * @property string|null $sender_email_address
 * @property array|null $widget_origins
 * @property bool $is_widget_enabled
 * @property bool $is_widget_origin_restricted
 * @property string $locale
 * @property array|null $locale_list
 * @property string|null $timezone
 * @property EnlivyObject|array{}|null $working_hours
 * @property string $assignment_mode
 * @property string|null $expected_reply_time
 * @property string $email_collect_mode
 * @property string $email_style
 * @property bool $single_open_conversation_enabled
 * @property bool $is_visitor_tracking_enabled
 * @property array|null $tracked_query_parameters
 * @property bool $auto_response_enabled
 * @property bool $is_quarantine_enabled
 * @property int|null $quarantine_score_threshold
 * @property bool $allow_messages_after_resolved
 * @property int|null $close_after_resolved_days
 * @property int|null $inactivity_reminder_days
 * @property int|null $auto_resolve_after_days
 * @property int|null $reply_target_hours
 * @property int|null $effective_reply_target_hours
 * @property string $effective_reply_target_hours_source
 * @property int|null $reply_target_urgent_hours
 * @property int|null $effective_reply_target_urgent_hours
 * @property int|null $reply_target_high_hours
 * @property int|null $effective_reply_target_high_hours
 * @property string|null $reply_target_clock
 * @property string $effective_reply_target_clock
 * @property string|null $organization_helpdesk_team_id
 * @property bool $is_active
 * @property bool $is_default
 * @property int $order
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $default_teammate
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_api_credential
 * @property (EnlivyObject&object{data: mixed})|null $organization_project
 * @property (EnlivyObject&object{data: mixed})|null $owner_teammate
 * @property (EnlivyObject&object{data: mixed})|null $team
 */
class HelpdeskInbox extends ApiResource
{
    public const ?string OBJECT_NAME = 'helpdesk_inbox';
}
