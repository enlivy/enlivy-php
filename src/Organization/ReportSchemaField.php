<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $title
 * @property EnlivyObject|array{}|null $title_lang_map
 * @property EnlivyObject|array{}|null $description_lang_map
 * @property EnlivyObject|array{}|null $options_lang_map
 * @property string $type
 * @property string|null $default
 * @property bool $is_required
 * @property int|null $order
 * @property EnlivyObject|array{}|null $style_settings
 * @property EnlivyObject|array{}|null $conditional_logic_settings
 * @property EnlivyObject|array{}|null $instructions_lang_map
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $report_schema
 */
class ReportSchemaField extends ApiResource
{
    public const ?string OBJECT_NAME = 'report_schema_field';
}
