<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_engagement_sequence_id
 * @property string|null $organization_user_id
 * @property string|null $organization_prospect_id
 * @property string $status
 * @property string|null $exit_reason
 * @property int $next_position
 * @property string|null $next_step_at
 * @property string|null $ended_at
 * @property string $created_at
 * @property string $updated_at
 */
class EngagementSequenceEnrollment extends ApiResource
{
    public const ?string OBJECT_NAME = 'engagement_sequence_enrollment';
}
