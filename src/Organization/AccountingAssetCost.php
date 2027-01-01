<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_accounting_asset_id
 * @property string $kind
 * @property string|null $organization_asset_movement_line_id
 * @property string|null $organization_invoice_id
 * @property string|null $organization_invoice_line_item_id
 * @property string $costed_on
 * @property string $amount
 * @property string|null $expensed_amount
 * @property string $currency
 * @property string|null $created_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_accounting_asset
 */
class AccountingAssetCost extends ApiResource
{
    public const ?string OBJECT_NAME = 'accounting_asset_cost';
}
