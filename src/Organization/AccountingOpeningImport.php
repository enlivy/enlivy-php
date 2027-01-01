<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_accounting_fiscal_year_id
 * @property string|null $organization_accounting_entry_id
 * @property string $format
 * @property int $file_size
 * @property string $content_hash
 * @property EnlivyObject|array{} $mapping
 * @property string $balance_date
 * @property int $row_count
 * @property string $debit_total
 * @property string $credit_total
 * @property string $currency
 * @property bool $is_standing
 * @property string|null $replaces_organization_accounting_opening_import_id
 * @property string|null $replaced_by_organization_accounting_opening_import_id
 * @property string|null $replaced_at
 * @property array $to_state_next
 * @property string|null $created_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $created_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_accounting_entry
 * @property (EnlivyObject&object{data: mixed})|null $organization_accounting_fiscal_year
 */
class AccountingOpeningImport extends ApiResource
{
    public const ?string OBJECT_NAME = 'accounting_opening_import';
}
