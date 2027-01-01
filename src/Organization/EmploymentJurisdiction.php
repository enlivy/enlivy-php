<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_employment_id
 * @property string $axis
 * @property string $jurisdiction_code
 * @property string|null $jurisdiction_subdivision_iso_3166
 * @property string $effective_from
 * @property string|null $effective_to
 * @property string $source
 * @property string|null $source_reference
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_employment
 */
class EmploymentJurisdiction extends ApiResource
{
    public const ?string OBJECT_NAME = 'employment_jurisdiction';
}
