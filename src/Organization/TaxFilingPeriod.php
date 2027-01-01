<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_tax_filing_jurisdiction_id
 * @property string $organization_tax_type_id
 * @property string $period_start
 * @property string $period_end
 * @property string $tax_collectible
 * @property string $tax_paid_input
 * @property string $tax_withheld
 * @property string $adjustments
 * @property string $credit_carried_forward
 * @property string $credit_applied_from_previous
 * @property string $net_liability
 * @property string|null $filing_due_date
 * @property string|null $payment_due_date
 * @property string|null $currency
 * @property string $status
 * @property bool $is_liability_cleared
 * @property int $filing_version
 * @property string|null $filed_at
 * @property string|null $filing_reference
 * @property string|null $computed_tax_collectible
 * @property string|null $computed_tax_paid_input
 * @property string|null $computed_net_liability
 * @property string|null $computed_at
 * @property string|null $organization_tax_registration_id
 * @property string|null $pack_obligation_key
 * @property string|null $auto_imported_from
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $payments
 * @property (EnlivyObject&object{data: mixed})|null $tax_filing_jurisdiction
 * @property (EnlivyObject&object{data: mixed})|null $tax_registration
 * @property (EnlivyObject&object{data: mixed})|null $tax_type
 */
class TaxFilingPeriod extends ApiResource
{
    public const ?string OBJECT_NAME = 'tax_filing_period';
}
