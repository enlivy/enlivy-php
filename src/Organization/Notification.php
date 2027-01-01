<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string|null $organization_id
 * @property string $event
 * @property string $type
 * @property string $title
 * @property string|null $sent_to_email_address
 * @property string|null $sent_to_organization_user_id
 * @property string|null $sent_by_user_id
 * @property string|null $sent_from_email_address
 * @property string|null $sent_from_email_name
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $message_deliveries
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $sent_by_user
 * @property (EnlivyObject&object{data: mixed})|null $sent_to_organization_user
 * @property (EnlivyObject&object{data: mixed})|null $subjects
 */
class Notification extends ApiResource
{
    public const ?string OBJECT_NAME = 'notification';
}
