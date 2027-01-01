<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_helpdesk_inbox_id
 * @property string $name
 * @property string|null $from_email_address
 * @property string|null $from_domain
 * @property string|null $subject_contains
 * @property string|null $to_email_address
 * @property string $action
 * @property int $order
 * @property bool $is_active
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $inbox
 * @property (EnlivyObject&object{data: mixed})|null $organization
 */
class HelpdeskInboundEmailRule extends ApiResource
{
    public const ?string OBJECT_NAME = 'helpdesk_inbound_email_rule';
}
