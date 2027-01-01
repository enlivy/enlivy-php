<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_helpdesk_conversation_id
 * @property string|null $organization_user_id
 * @property string|null $organization_prospect_id
 * @property string|null $name
 * @property string $email
 * @property bool $notifications_enabled
 * @property string $source
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $conversation
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_prospect
 * @property (EnlivyObject&object{data: mixed})|null $organization_user
 */
class HelpdeskConversationParticipant extends ApiResource
{
    public const ?string OBJECT_NAME = 'helpdesk_conversation_participant';
}
