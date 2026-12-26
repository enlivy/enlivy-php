<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_asset_type_id
 * @property string|null $description
 * @property string|null $inventory_number
 * @property string|null $serial_number
 * @property string $acquired_on
 * @property string|null $organization_invoice_id
 * @property string|null $organization_invoice_line_item_id
 * @property string|null $purpose
 * @property string $acquired_quantity
 * @property string $held_quantity
 * @property string $held_on
 * @property array $positions
 * @property string|null $created_by_user_id
 * @property string|null $deleted_by_user_id
 * @property string $created_at
 * @property string $updated_at
 * @property string|null $deleted_at
 */
class Asset extends ApiResource
{
    public const ?string OBJECT_NAME = 'asset';
}
