<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_payslip_id
 * @property string|null $type
 * @property string $code
 * @property EnlivyObject|array{}|null $label_lang_map
 * @property string|null $quantity
 * @property string|null $unit_code
 * @property string|null $rate
 * @property string $amount
 * @property string $currency
 * @property string|null $source
 * @property string|null $source_reference_id
 * @property int $order
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_payslip
 */
class PayslipLine extends ApiResource
{
    public const ?string OBJECT_NAME = 'payslip_line';
}
