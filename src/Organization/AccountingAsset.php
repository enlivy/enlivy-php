<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_asset_id
 * @property string $kind
 * @property string|null $class_code
 * @property string $organization_accounting_account_id
 * @property string $held_quantity
 * @property string|null $put_in_use_on
 * @property string $initial_value
 * @property string $currency
 * @property string|null $brought_in_on
 * @property string $accumulated_depreciation
 * @property string $book_value
 * @property bool $is_below_capitalization_threshold
 * @property string|null $created_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_accounting_account
 * @property (EnlivyObject&object{data: mixed})|null $organization_accounting_spread
 * @property (EnlivyObject&object{data: mixed})|null $organization_asset
 */
class AccountingAsset extends ApiResource
{
    public const ?string OBJECT_NAME = 'accounting_asset';
}
