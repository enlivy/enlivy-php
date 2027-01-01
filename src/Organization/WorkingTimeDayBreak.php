<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_working_time_day_id
 * @property string $type
 * @property string $started_at
 * @property string $ended_at
 * @property int $minutes
 * @property bool $is_paid
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_working_time_day
 */
class WorkingTimeDayBreak extends ApiResource
{
    public const ?string OBJECT_NAME = 'working_time_day_break';
}
