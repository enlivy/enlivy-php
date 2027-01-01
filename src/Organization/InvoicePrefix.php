<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_project_id
 * @property string $name
 * @property string $alias
 * @property string|null $description
 * @property int $current_number
 * @property string $type
 * @property bool $reset_yearly
 * @property int|null $counter_year
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_project
 */
class InvoicePrefix extends ApiResource
{
    public const ?string OBJECT_NAME = 'invoice_prefix';
}
