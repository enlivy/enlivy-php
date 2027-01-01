<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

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
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization_prospect
 * @property (EnlivyObject&object{data: mixed})|null $organization_user
 */
class EngagementSequenceEnrollment extends ApiResource
{
    public const ?string OBJECT_NAME = 'engagement_sequence_enrollment';
}
