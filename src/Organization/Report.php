<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_project_id
 * @property string $organization_report_schema_id
 * @property string $organization_user_id
 * @property string $organization_user_role_id
 * @property string|null $organization_task_id
 * @property string|null $recipient_organization_user_id
 * @property string $status
 * @property string $acknowledgement
 * @property bool $awaiting_acknowledgement
 * @property EnlivyObject|array{}|null $report_map
 * @property string $locale
 * @property string $report_date
 * @property string|null $period_from
 * @property string|null $period_to
 * @property int|null $worked_minutes
 * @property string|null $submitted_at
 * @property string|null $acknowledged_at
 * @property string|null $acknowledged_by_organization_user_id
 * @property bool|null $can_edit
 * @property string|null $can_edit_until
 * @property bool|null $can_acknowledge
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $acknowledged_by_organization_user
 * @property mixed $author_portal_access
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property mixed $links
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_project
 * @property (EnlivyObject&object{data: mixed})|null $organization_task
 * @property (EnlivyObject&object{data: mixed})|null $organization_user
 * @property (EnlivyObject&object{data: mixed})|null $organization_user_role
 * @property (EnlivyObject&object{data: mixed})|null $recipient_organization_user
 * @property (EnlivyObject&object{data: mixed})|null $report_schema
 * @property mixed $schema_snapshot
 */
class Report extends ApiResource
{
    public const ?string OBJECT_NAME = 'report';
}
