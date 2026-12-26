<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $kind
 * @property string $arose_in_year_ending
 * @property string $amount
 * @property string $currency
 * @property string $previously_recovered_amount
 * @property string|null $usable_through
 * @property string|null $organization_tax_return_file_id
 * @property string $source
 * @property string|null $description
 * @property string|null $created_by_user_id
 * @property string $created_at
 * @property string $updated_at
 * @property string|null $deleted_at
 */
class AccountingProfitTaxCarryforward extends ApiResource
{
    public const ?string OBJECT_NAME = 'accounting_profit_tax_carryforward';
}
