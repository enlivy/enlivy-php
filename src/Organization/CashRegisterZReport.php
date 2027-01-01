<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_cash_register_id
 * @property int $number
 * @property string $display_number
 * @property string $issued_at
 * @property int $receipt_count
 * @property string $currency
 * @property string $sub_total
 * @property string $tax_total
 * @property string $total
 * @property string $cash_total
 * @property string $card_total
 * @property string $other_total
 * @property bool $has_file
 * @property string|null $created_by_user_id
 * @property string|null $deleted_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $created_by_user
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $lines
 * @property (EnlivyObject&object{data: mixed})|null $organization_cash_register
 * @property (EnlivyObject&object{data: mixed})|null $taxes
 */
class CashRegisterZReport extends ApiResource
{
    public const ?string OBJECT_NAME = 'cash_register_z_report';
}
