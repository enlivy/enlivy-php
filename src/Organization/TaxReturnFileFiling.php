<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_tax_return_file_id
 * @property string $status
 * @property int $sequence
 * @property string|null $retracts_organization_tax_return_file_filing_id
 * @property bool $is_retracted
 * @property string|null $filed_on
 * @property string|null $authority_reference
 * @property string|null $file_name
 * @property string|null $mime_type
 * @property int|null $file_size
 * @property string|null $recorded_by_user_id
 * @property string $created_at
 * @property string $updated_at
 */
class TaxReturnFileFiling extends ApiResource
{
    public const ?string OBJECT_NAME = 'tax_return_file_filing';
}
