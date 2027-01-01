<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property float $balance
 * @property string $currency
 * @property string|null $bank_name
 * @property string|null $bank_address
 * @property string $bank_country_code
 * @property EnlivyObject|array $account_information
 * @property string $type
 * @property string|null $sync_provider
 * @property string|null $organization_bank_account_data_bridge_id
 * @property string|null $organization_bank_account_data_bridge_last_synced_at
 * @property string|null $organization_bank_account_data_bridge_account
 * @property string|null $organization_bank_account_data_bridge_sync_from
 * @property string|null $organization_bank_account_data_bridge_next_sync_at
 * @property array|null $payment_qr_types
 * @property string|null $holder_organization_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property mixed $bank_account_data_account_detail
 * @property (EnlivyObject&object{data: mixed})|null $bank_account_data_bridge
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property mixed $tag_ids
 */
class BankAccount extends ApiResource
{
    public const ?string OBJECT_NAME = 'bank_account';
}
