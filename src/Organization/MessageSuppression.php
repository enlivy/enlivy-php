<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $channel
 * @property string $recipient
 * @property string $reason
 * @property string|null $organization_message_delivery_id
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class MessageSuppression extends ApiResource
{
    public const ?string OBJECT_NAME = 'message_suppression';
}
