<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string|null $organization_id
 * @property string $organization_prospect_id
 * @property string|null $performed_by_organization_user_id
 * @property string|null $organization_report_id
 * @property string|null $from_assigned_organization_user_id
 * @property string|null $to_assigned_organization_user_id
 * @property string|null $organization_file_id
 * @property string|null $organization_prospect_stage_path_id
 * @property string|null $from_organization_prospect_stage_id
 * @property string|null $to_organization_prospect_stage_id
 * @property string|null $organization_project_prospect_stage_id
 * @property string $title
 * @property string|null $description
 * @property string|null $outcome
 * @property string|null $activity_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property (EnlivyObject&object{data: mixed})|null $created_by_user
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_file
 * @property (EnlivyObject&object{data: mixed})|null $organization_prospect
 * @property (EnlivyObject&object{data: mixed})|null $organization_prospect_stage_path
 * @property (EnlivyObject&object{data: mixed})|null $organization_report
 * @property (EnlivyObject&object{data: mixed})|null $performed_by_organization_user
 */
class ProspectActivity extends ApiResource
{
    public const ?string OBJECT_NAME = 'prospect_activity';
}
