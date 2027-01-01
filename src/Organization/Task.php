<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_project_id
 * @property string|null $requested_report_schema_id
 * @property string|null $parent_organization_task_id
 * @property string|null $organization_task_stage_id
 * @property string $title
 * @property string|null $content
 * @property string $status
 * @property string|null $status_changed_at
 * @property string|null $board_rank
 * @property string $origin
 * @property string|null $due_at
 * @property string|null $completed_at
 * @property string|null $completed_by_organization_user_id
 * @property string|null $cancelled_at
 * @property string|null $cancelled_by_organization_user_id
 * @property string|null $cancel_reason
 * @property string|null $created_by_organization_user_id
 * @property int $children_count
 * @property int $open_children_count
 * @property int $completed_children_count
 * @property int $comments_count
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property (EnlivyObject&object{data: mixed})|null $cancelled_by_organization_user
 * @property (EnlivyObject&object{data: mixed})|null $completed_by_organization_user
 * @property (EnlivyObject&object{data: mixed})|null $created_by_organization_user
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_files
 * @property (EnlivyObject&object{data: mixed})|null $organization_invoices
 * @property (EnlivyObject&object{data: mixed})|null $organization_project
 * @property (EnlivyObject&object{data: mixed})|null $organization_prospects
 * @property (EnlivyObject&object{data: mixed})|null $organization_task_participants
 * @property (EnlivyObject&object{data: mixed})|null $organization_task_stage
 * @property (EnlivyObject&object{data: mixed})|null $parent_organization_task
 * @property (EnlivyObject&object{data: mixed})|null $related_organization_tasks
 * @property mixed $tag_ids
 */
class Task extends ApiResource
{
    public const ?string OBJECT_NAME = 'task';
}
