<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_helpdesk_conversation_id
 * @property string|null $reader_organization_user_id
 * @property string|null $reader_organization_helpdesk_visitor_id
 * @property string $last_read_organization_helpdesk_conversation_message_id
 * @property string $last_read_message_at
 * @property string $last_read_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $conversation
 * @property (EnlivyObject&object{data: mixed})|null $last_read_message
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $reader_organization_user
 * @property (EnlivyObject&object{data: mixed})|null $reader_visitor
 */
class HelpdeskConversationRead extends ApiResource
{
    public const ?string OBJECT_NAME = 'helpdesk_conversation_read';
}
