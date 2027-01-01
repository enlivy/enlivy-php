<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_accounting_journal_id
 * @property string $organization_accounting_period_id
 * @property string $organization_accounting_fiscal_year_id
 * @property string $entry_date
 * @property int|null $number
 * @property string|null $formatted_number
 * @property string|null $document_kind
 * @property string|null $document_number
 * @property string|null $document_date
 * @property string|null $description
 * @property string $origin
 * @property string|null $source_type
 * @property string|null $source_id
 * @property string|null $closing_kind
 * @property string $status
 * @property string|null $posted_at
 * @property string|null $posted_by_user_id
 * @property string|null $reverses_organization_accounting_entry_id
 * @property string|null $reversal_reason
 * @property string|null $created_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $lines
 * @property (EnlivyObject&object{data: mixed})|null $organization_accounting_journal
 * @property (EnlivyObject&object{data: mixed})|null $organization_accounting_period
 * @property (EnlivyObject&object{data: mixed})|null $reversed_by_organization_accounting_entry
 * @property (EnlivyObject&object{data: mixed})|null $reverses_organization_accounting_entry
 */
class AccountingEntry extends ApiResource
{
    public const ?string OBJECT_NAME = 'accounting_entry';
}
