<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $kind
 * @property string $acknowledgement
 * @property bool|null $kind_locked
 * @property string $title
 * @property EnlivyObject|array{}|null $title_lang_map
 * @property EnlivyObject|array{}|null $description_lang_map
 * @property EnlivyObject|array{}|null $instructions_lang_map
 * @property string $frequency
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property array|null $access
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $report_schema_fields
 */
class ReportSchema extends ApiResource
{
    public const ?string OBJECT_NAME = 'report_schema';
}
