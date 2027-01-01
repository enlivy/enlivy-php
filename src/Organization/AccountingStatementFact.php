<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_accounting_fiscal_year_id
 * @property string $statement_form
 * @property string $statement_row
 * @property string $statement_column
 * @property string $value
 * @property string|null $currency
 * @property string|null $created_by_user_id
 * @property string|null $stated_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_accounting_fiscal_year
 */
class AccountingStatementFact extends ApiResource
{
    public const ?string OBJECT_NAME = 'accounting_statement_fact';
}
