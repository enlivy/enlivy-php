<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string|null $organization_id
 * @property string|null $sent_to_organization_user_id
 * @property string|null $sent_to_organization_prospect_id
 * @property string|null $sent_to_email_address
 * @property string|null $delivery_status
 * @property string|null $opened_at
 * @property string|null $clicked_at
 * @property string|null $abandoned_at
 * @property string|null $created_at
 * @property (EnlivyObject&object{data: mixed})|null $sent_to_organization_prospect
 * @property (EnlivyObject&object{data: mixed})|null $sent_to_organization_user
 */
class EngagementEmailRecipient extends ApiResource
{
    public const ?string OBJECT_NAME = 'engagement_email_recipient';
}
