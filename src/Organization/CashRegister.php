<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property string $fiscal_serial_number
 * @property string $organization_bank_account_id
 * @property string|null $organization_asset_place_id
 * @property string|null $created_by_user_id
 * @property string|null $deleted_by_user_id
 * @property string $created_at
 * @property string $updated_at
 * @property string|null $deleted_at
 */
class CashRegister extends ApiResource
{
    public const ?string OBJECT_NAME = 'cash_register';
}
