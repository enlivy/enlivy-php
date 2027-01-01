<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $direction
 * @property string $source_type
 * @property string|null $source_id
 * @property string|null $source_line_id
 * @property string $tax_point_date
 * @property string|null $document_date
 * @property string $country_code
 * @property string|null $scheme
 * @property string $regime
 * @property bool $is_reverse_charge
 * @property bool $is_self_assessed
 * @property string|null $category
 * @property string|null $rate
 * @property string $base_amount
 * @property string $tax_amount
 * @property string $currency
 * @property string|null $source_currency
 * @property string|null $source_base_amount
 * @property string|null $source_tax_amount
 * @property string|null $applied_exchange_rate
 * @property string|null $applied_exchange_rate_provider
 * @property string|null $counterparty_name
 * @property string|null $counterparty_country_code
 * @property string|null $counterparty_subdivision
 * @property string|null $counterparty_vat_number
 * @property bool|null $counterparty_is_business
 * @property bool|null $counterparty_is_vat_registered
 * @property string|null $supply_type
 * @property string|null $deduction_rate
 * @property int $transaction_count
 * @property string|null $organization_tax_filing_jurisdiction_id
 * @property string|null $organization_tax_type_id
 * @property string|null $organization_tax_filing_period_id
 * @property string|null $created_by_user_id
 * @property string|null $applied_exchange_rate_effective_date
 * @property bool|null $counterparty_applies_cash_accounting
 * @property string|null $counterparty_registration_number
 * @property string|null $document_number
 * @property string|null $document_series
 * @property string|null $document_type
 * @property bool $is_deferred
 * @property string|null $organization_bank_transaction_id
 * @property string|null $organization_bank_transactions_connection_entity_id
 * @property string|null $revenue_type
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $tax_filing_jurisdiction
 * @property (EnlivyObject&object{data: mixed})|null $tax_filing_period
 * @property (EnlivyObject&object{data: mixed})|null $tax_type
 */
class TaxEvent extends ApiResource
{
    public const ?string OBJECT_NAME = 'tax_event';
}
