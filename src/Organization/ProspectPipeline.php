<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string|null $organization_id
 * @property EnlivyObject|array{} $title_lang_map
 * @property EnlivyObject|array{}|null $description_lang_map
 * @property string|null $rgba_color_code
 * @property int $order
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property EnlivyObject|null $permissions In the customer portal: what the person who reads it may do there
 * @property list<EnlivyObject>|null $projects In the customer portal: the same of each project
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $stages
 */
class ProspectPipeline extends ApiResource
{
    public const ?string OBJECT_NAME = 'prospect_pipeline';
}
