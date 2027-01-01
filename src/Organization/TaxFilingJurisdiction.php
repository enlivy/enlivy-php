<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $jurisdiction_code
 * @property string $jurisdiction_name
 * @property EnlivyObject|array{}|null $note_lang_map
 * @property bool $is_active
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization
 */
class TaxFilingJurisdiction extends ApiResource
{
    public const ?string OBJECT_NAME = 'tax_filing_jurisdiction';
}
