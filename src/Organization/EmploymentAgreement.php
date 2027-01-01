<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_employment_id
 * @property string $type
 * @property string|null $value
 * @property string $effective_from
 * @property string|null $effective_to
 * @property string $source
 * @property string|null $source_reference
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class EmploymentAgreement extends ApiResource
{
    public const ?string OBJECT_NAME = 'employment_agreement';
}
