<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_receiver_user_id
 * @property string|null $organization_sender_user_id
 * @property string|null $organization_contract_id
 * @property string|null $organization_employment_id
 * @property string|null $period_start
 * @property string|null $period_end
 * @property string|null $status
 * @property string $payment_method
 * @property string $gross_total
 * @property string $employee_contributions_total
 * @property string $tax_relief_total
 * @property string $taxable_amount
 * @property string $net_total
 * @property string $tax_total
 * @property string $post_tax_deductions_total
 * @property string $paid_total
 * @property string $employer_contributions_total
 * @property string $total
 * @property string $currency
 * @property string|null $issued_at
 * @property string|null $paid_at
 * @property string|null $deleted_by_user_id
 * @property string|null $deleted_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{state: mixed, entry: mixed, tax_filing_period: mixed, is_locked: mixed, locked_fields: mixed, reason: mixed, way_forward: mixed})|null $books
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $lines
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_employment
 * @property (EnlivyObject&object{data: mixed})|null $receiver_user
 * @property (EnlivyObject&object{data: mixed})|null $sender_user
 */
class Payslip extends ApiResource
{
    public const ?string OBJECT_NAME = 'payslip';
}
