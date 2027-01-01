<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_tax_return_file_id
 * @property string $status
 * @property string $source
 * @property string $line_key
 * @property string $into_line_key
 * @property string $section
 * @property string $currency
 * @property string $base_amount
 * @property string $tax_amount
 * @property string $tax_owed
 * @property string|null $reason
 * @property string|null $period_start
 * @property string|null $period_end
 * @property string|null $correctable_until
 * @property EnlivyObject|null $estimated_accessories
 * @property string|null $created_by_user_id
 * @property string|null $approved_at
 * @property string|null $approved_by_user_id
 * @property string|null $dismissed_at
 * @property string|null $dismissed_by_user_id
 * @property string|null $dismissal_reason
 * @property string|null $declared_in_organization_tax_return_file_id
 * @property string|null $declared_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $approved_by_user
 * @property (EnlivyObject&object{data: mixed})|null $created_by_user
 * @property (EnlivyObject&object{data: mixed})|null $declared_in_tax_return_file
 * @property (EnlivyObject&object{data: mixed})|null $dismissed_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $tax_return_file
 */
class TaxReturnCorrection extends ApiResource
{
    public const ?string OBJECT_NAME = 'tax_return_correction';
}
