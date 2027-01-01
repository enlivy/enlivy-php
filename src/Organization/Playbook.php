<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $title
 * @property string|null $description
 * @property string|null $organization_playbook_id
 * @property string|null $organization_project_id
 * @property string $procedure_organization_owner_user_id
 * @property string|null $procedure_video_url
 * @property string|null $procedure_start_point
 * @property array|null $procedure_start_point_inputs
 * @property array|null $procedure_process_steps
 * @property array $procedure_process_checklist
 * @property array|null $procedure_files
 * @property string|null $procedure_end_point
 * @property array|null $procedure_end_point_outputs
 * @property array|null $procedure_best_practices
 * @property array|null $procedure_faqs
 * @property string|null $locale
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property array|null $access
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_project
 * @property (EnlivyObject&object{data: mixed})|null $parent_organization_playbook
 * @property (EnlivyObject&object{data: mixed})|null $procedure_organization_owner_user
 * @property mixed $tag_ids
 */
class Playbook extends ApiResource
{
    public const ?string OBJECT_NAME = 'playbook';
}
