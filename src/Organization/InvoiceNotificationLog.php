<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_invoice_id
 * @property string $type
 * @property string|null $sent_by_user_id
 * @property string|null $sent_to
 * @property array|null $sent_cc
 * @property string|null $sent_to_organization_user_id
 * @property string $message
 * @property string|null $deleted_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $message_deliveries
 * @property (EnlivyObject&object{data: mixed})|null $organization
 */
class InvoiceNotificationLog extends ApiResource
{
    public const ?string OBJECT_NAME = 'invoice_notification_log';
}
