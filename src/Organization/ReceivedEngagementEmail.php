<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

/**
 * @property string $id
 * @property string|null $organization_engagement_email_id
 * @property string $subject
 * @property array $blocks
 * @property string|null $sent_at
 */
class ReceivedEngagementEmail extends ApiResource
{
    public const ?string OBJECT_NAME = 'received_engagement_email';
}
