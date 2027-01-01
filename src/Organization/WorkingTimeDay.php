<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_employment_id
 * @property string $date
 * @property string $disposition
 * @property string $origin
 * @property string|null $recorded_by_user_id
 * @property string|null $recorded_at
 * @property string|null $attested_by_user_id
 * @property string|null $attested_by_organization_user_id
 * @property string|null $attested_at
 * @property string|null $attestation_method
 * @property string $attestation_status
 * @property int|null $last_attested_version
 * @property string|null $source_type
 * @property string|null $source_reference
 * @property string|null $started_at
 * @property string|null $ended_at
 * @property int $break_minutes
 * @property string $worked_hours
 * @property string $worked_days
 * @property string $night_hours
 * @property string $overtime_hours
 * @property string $weekend_hours
 * @property string|null $absence_reason
 * @property bool $absence_reason_redacted
 * @property string|null $work_site
 * @property int $version
 * @property string $content_hash
 * @property string|null $derived_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_employment
 * @property (EnlivyObject&object{data: mixed})|null $organization_working_time_day_breaks
 */
class WorkingTimeDay extends ApiResource
{
    public const ?string OBJECT_NAME = 'working_time_day';
}
