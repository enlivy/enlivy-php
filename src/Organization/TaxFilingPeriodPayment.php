<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_tax_filing_period_id
 * @property string|null $organization_bank_account_id
 * @property string|null $organization_bank_transaction_id
 * @property string $payment_type
 * @property string $payment_date
 * @property string|null $payment_method
 * @property string $amount
 * @property string|null $currency
 * @property string|null $reference
 * @property string $status
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property (EnlivyObject&object{data: mixed})|null $bank_account
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $tax_filing_period
 */
class TaxFilingPeriodPayment extends ApiResource
{
    public const ?string OBJECT_NAME = 'tax_filing_period_payment';
}
