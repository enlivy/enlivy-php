<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_employment_id
 * @property string|null $effective_from
 * @property string|null $effective_to
 * @property string $norm_hours_per_day
 * @property string $norm_days_per_week
 * @property string|null $unit
 * @property string|null $schedule_pattern
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_employment
 */
class WorkingTimeTerm extends ApiResource
{
    public const ?string OBJECT_NAME = 'working_time_term';
}
