<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $channel
 * @property string $dispatch_id
 * @property int $attempt
 * @property string $purpose
 * @property string|null $subject_type
 * @property string|null $subject_id
 * @property string|null $notification_log_type
 * @property string|null $notification_log_id
 * @property string $recipient
 * @property string|null $recipient_country_code
 * @property string|null $organization_api_credential_id
 * @property string|null $service
 * @property string|null $sender_kind
 * @property string|null $sender_value
 * @property string $status
 * @property string|null $error_category
 * @property string|null $provider_message_id
 * @property string|null $provider_error_code
 * @property string|null $encoding
 * @property int|null $segments
 * @property string|null $accepted_at
 * @property string|null $delivered_at
 * @property string|null $failed_at
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class MessageDelivery extends ApiResource
{
    public const ?string OBJECT_NAME = 'message_delivery';
}
