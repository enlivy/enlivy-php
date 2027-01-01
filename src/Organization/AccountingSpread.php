<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $kind
 * @property string|null $organization_accounting_asset_id
 * @property string|null $organization_accounting_entry_line_id
 * @property string $release_organization_accounting_account_id
 * @property string $held_organization_accounting_account_id
 * @property string $amount
 * @property string $currency
 * @property string $previously_released_amount
 * @property string $first_month
 * @property int $months
 * @property string $last_month
 * @property string|null $stopped_after
 * @property string|null $description
 * @property string|null $created_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $held_organization_accounting_account
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_accounting_asset
 * @property (EnlivyObject&object{data: mixed})|null $organization_accounting_entry_line
 * @property (EnlivyObject&object{data: mixed})|null $release_organization_accounting_account
 * @property mixed $releases
 */
class AccountingSpread extends ApiResource
{
    public const ?string OBJECT_NAME = 'accounting_spread';
}
