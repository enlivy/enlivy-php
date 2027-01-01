<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_contract_id
 * @property string $organization_contract_signature_id
 * @property string|null $type
 * @property string|null $event
 * @property string $event_label
 * @property string|null $sent_to
 * @property string|null $sent_from
 * @property string|null $sent_from_name
 * @property string|null $subject
 * @property string $status
 * @property string|null $provider_message_id
 * @property string|null $verified_at
 * @property string|null $ip_address
 * @property string|null $created_at
 * @property (EnlivyObject&object{data: mixed})|null $message_deliveries
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_contract
 * @property (EnlivyObject&object{data: mixed})|null $organization_contract_signature
 */
class ContractSignatureNotificationLog extends ApiResource
{
    public const ?string OBJECT_NAME = 'contract_signature_notification_log';
}
