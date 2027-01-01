<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property EnlivyObject|array{} $title_lang_map
 * @property EnlivyObject|array{} $description_lang_map
 * @property string|null $locale
 * @property array|null $locale_list
 * @property string|null $default_organization_prospect_stage_id
 * @property string|null $default_inbound_organization_prospect_stage_id
 * @property EnlivyObject|array{}|null $custom_inbound_success_title_lang_map
 * @property EnlivyObject|array{}|null $custom_inbound_success_message_lang_map
 * @property array|null $custom_inbound_success_actions
 * @property string|null $branding_name
 * @property string|null $branding_logo_organization_file_id
 * @property string|null $branding_icon_organization_file_id
 * @property string|null $deleted_by_user_id
 * @property string|null $deleted_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property mixed $access
 * @property mixed $available_pipelines
 * @property (EnlivyObject&object{data: mixed})|null $branding_icon_file
 * @property (EnlivyObject&object{data: mixed})|null $branding_logo_file
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $resource_bundle_attachments
 * @property (EnlivyObject&object{data: mixed})|null $resource_bundles
 * @property mixed $tag_ids
 */
class Project extends ApiResource
{
    public const ?string OBJECT_NAME = 'project';
}
