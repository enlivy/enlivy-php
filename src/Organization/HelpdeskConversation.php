<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_helpdesk_inbox_id
 * @property string|null $organization_project_id
 * @property string|null $organization_helpdesk_visitor_id
 * @property string|null $assigned_organization_helpdesk_teammate_id
 * @property string|null $organization_helpdesk_team_id
 * @property string|null $contact_organization_user_id
 * @property string|null $contact_organization_prospect_id
 * @property string|null $merged_into_organization_helpdesk_conversation_id
 * @property string|null $continued_from_organization_helpdesk_conversation_id
 * @property int|null $number
 * @property string $display_number
 * @property string $source
 * @property string $state
 * @property string|null $contact_name
 * @property string|null $contact_email
 * @property string|null $locale
 * @property string|null $subject
 * @property string $priority
 * @property int|null $rating
 * @property string|null $rating_comment
 * @property string|null $rating_requested_at
 * @property string|null $rated_at
 * @property string|null $snoozed_until
 * @property string|null $resolved_at
 * @property string|null $closed_at
 * @property string|null $spam_at
 * @property int|null $unread_count
 * @property string|null $last_message_type
 * @property string|null $last_message_preview
 * @property string|null $last_message_at
 * @property string|null $waiting_on
 * @property string|null $waiting_since
 * @property string|null $reply_due_soon_at
 * @property string|null $reply_due_at
 * @property EnlivyObject|array{}|null $lifecycle
 * @property string|null $organization_notification_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $assigned_teammate
 * @property (EnlivyObject&object{data: mixed})|null $attachments
 * @property (EnlivyObject&object{data: mixed})|null $contact_organization_prospect
 * @property (EnlivyObject&object{data: mixed})|null $contact_organization_user
 * @property (EnlivyObject&object{data: mixed})|null $continued_from
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property mixed $engagement_email
 * @property (EnlivyObject&object{data: mixed})|null $inbox
 * @property (EnlivyObject&object{data: mixed})|null $merged_into
 * @property (EnlivyObject&object{data: mixed})|null $messages
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_project
 * @property (EnlivyObject&object{data: mixed})|null $participants
 * @property (EnlivyObject&object{data: mixed})|null $reads
 * @property mixed $tag_ids
 * @property (EnlivyObject&object{data: mixed})|null $team
 * @property (EnlivyObject&object{data: mixed})|null $visitor
 */
class HelpdeskConversation extends ApiResource
{
    public const ?string OBJECT_NAME = 'helpdesk_conversation';
}
