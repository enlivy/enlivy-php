<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_project_id
 * @property string $kind
 * @property string $status
 * @property string $name
 * @property string $locale
 * @property string $subject
 * @property EnlivyObject $document
 * @property bool $ignores_opt_outs
 * @property string|null $utm_campaign
 * @property string|null $reply_organization_helpdesk_inbox_id
 * @property array $organization_engagement_list_ids
 * @property int|null $matched_count
 * @property int|null $opted_out_count
 * @property int|null $without_email_count
 * @property int|null $recipient_count
 * @property string|null $scheduled_at
 * @property string|null $sending_started_at
 * @property string|null $sent_at
 * @property string|null $cancelled_at
 * @property string|null $held_until
 * @property string|null $held_reason
 * @property string|null $created_by_user_id
 * @property string|null $sent_by_user_id
 * @property string|null $deleted_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $created_by_user
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $lists
 * @property (EnlivyObject&object{data: mixed})|null $organization_project
 * @property (EnlivyObject&object{data: mixed})|null $reply_inbox
 * @property (EnlivyObject&object{data: mixed})|null $sent_by_user
 * @property mixed $stats
 */
class EngagementEmail extends ApiResource
{
    public const ?string OBJECT_NAME = 'engagement_email';
}
