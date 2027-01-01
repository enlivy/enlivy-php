<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_accounting_fiscal_year_id
 * @property string $kind
 * @property string $adjusted_on
 * @property string|null $organization_accounting_account_id
 * @property string|null $organization_accounting_entry_id
 * @property string|null $source_type
 * @property string|null $source_id
 * @property string $amount
 * @property string|null $basis_amount
 * @property string $currency
 * @property string $status
 * @property string $source
 * @property string|null $description
 * @property string|null $reason
 * @property string|null $dismissal_reason
 * @property string|null $approved_by_user_id
 * @property string|null $approved_at
 * @property string|null $dismissed_by_user_id
 * @property string|null $dismissed_at
 * @property string|null $created_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_accounting_account
 * @property (EnlivyObject&object{data: mixed})|null $organization_accounting_entry
 * @property (EnlivyObject&object{data: mixed})|null $organization_accounting_fiscal_year
 */
class AccountingProfitTaxAdjustment extends ApiResource
{
    public const ?string OBJECT_NAME = 'accounting_profit_tax_adjustment';
}
