<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_prospect_pipeline_id
 * @property EnlivyObject|array{} $title_lang_map
 * @property EnlivyObject|array{}|null $description_lang_map
 * @property string $stage_type
 * @property string|null $rgba_color_code
 * @property int $order
 * @property int|null $is_stuck_threshold_days
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $paths
 * @property (EnlivyObject&object{data: mixed})|null $pipeline
 */
class ProspectStage extends ApiResource
{
    public const ?string OBJECT_NAME = 'prospect_stage';
}
