<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_tax_filing_period_id
 * @property string|null $corrects_organization_tax_return_file_id
 * @property string $country_code
 * @property string $return_key
 * @property string $period_start
 * @property string $period_end
 * @property int $filing_version
 * @property string $file_name
 * @property string $mime_type
 * @property int $file_size
 * @property string $content_hash
 * @property string $source
 * @property string|null $writer_format
 * @property string $handover
 * @property bool $has_handover_file
 * @property int|null $handover_file_size
 * @property string|null $handover_content_hash
 * @property string $official_verdict
 * @property EnlivyObject|null $official_check
 * @property string|null $official_checked_at
 * @property string|null $tax_collectible
 * @property string|null $tax_paid_input
 * @property string|null $net_liability
 * @property bool $has_filings
 * @property EnlivyObject|null $confirmation
 * @property string|null $created_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property mixed $corrects
 * @property (EnlivyObject&object{data: mixed})|null $created_by_user
 * @property (EnlivyObject&object{data: mixed})|null $filings
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $tax_filing_period
 */
class TaxReturnFile extends ApiResource
{
    public const ?string OBJECT_NAME = 'tax_return_file';
}
