<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_engagement_sequence_id
 * @property int $position
 * @property string $organization_engagement_email_id
 * @property int $wait_minutes
 * @property string $created_at
 * @property string $updated_at
 */
class EngagementSequenceStep extends ApiResource
{
    public const ?string OBJECT_NAME = 'engagement_sequence_step';
}
