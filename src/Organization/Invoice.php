<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_invoice_id
 * @property string|null $organization_bank_account_id
 * @property string|null $organization_invoice_prefix_id
 * @property string|null $organization_sender_user_id
 * @property string|null $organization_receiver_user_id
 * @property string|null $organization_receiver_user_address_id
 * @property string|null $organization_receiver_shipping_user_address_id
 * @property string|null $organization_contract_id
 * @property string|null $number
 * @property bool|null $will_number_be_auto_assigned
 * @property string|null $formatted_number
 * @property string $status
 * @property string $source
 * @property string $type
 * @property string|null $payment_method
 * @property string|null $delivery_method
 * @property EnlivyObject|array|null $delivery_method_information
 * @property string $currency
 * @property float $sub_total
 * @property float $discount
 * @property float $tax_total
 * @property float $total
 * @property string $direction
 * @property string|null $issued_at
 * @property string|null $due_at
 * @property string|null $paid_at
 * @property string|null $finalized_at
 * @property string|null $locale
 * @property list<string>|null $locale_list
 * @property EnlivyObject|array{}|null $note_lang_map
 * @property string|null $peppol_project_reference
 * @property string|null $peppol_purchase_order_reference
 * @property string|null $peppol_sales_order_reference
 * @property array|null $peppol_exchange_push_options
 * @property string|null $peppol_exchange_scheduled_push_at
 * @property string|null $peppol_exchange_scheduled_pushed_at
 * @property array|null $peppol_exchanges_pushed
 * @property bool $receiver_has_custom_identity
 * @property bool|null $receiver_custom_identity_is_business
 * @property string|null $receiver_custom_identity_organization_type
 * @property string|null $receiver_custom_identity_name
 * @property bool $sender_has_custom_identity
 * @property bool|null $sender_custom_identity_is_business
 * @property string|null $sender_custom_identity_organization_type
 * @property string|null $sender_custom_identity_name
 * @property EnlivyObject|array|null $receiver_information
 * @property EnlivyObject|array|null $receiver_organization_information
 * @property string|null $receiver_country_code
 * @property EnlivyObject|array|null $sender_information
 * @property EnlivyObject|array|null $sender_organization_information
 * @property string|null $sender_country_code
 * @property bool $is_tax_charged
 * @property bool $is_downloadable
 * @property string|null $file_extension
 * @property array|null $bank_account_payment_qr_types
 * @property string|null $line_items_added_at
 * @property string|null $organization_cash_register_z_report_id
 * @property bool|null $sender_applies_cash_accounting
 * @property string|null $sender_cash_accounting_source
 * @property string|null $tax_total_source
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $organization_user_payment_method_id
 * @property string|null $payment_provider_reference
 * @property string|null $charge_first_failed_at Present only on API-charged invoices
 * @property int|null $charge_retry_count Present only on API-charged invoices
 * @property string|null $next_charge_retry_at Present only on API-charged invoices
 * @property string|null $charge_retry_exhausted_at Present only on API-charged invoices
 * @property (EnlivyObject&object{data: mixed})|null $bank_account
 * @property (EnlivyObject&object{data: mixed})|null $billing_schedule
 * @property (EnlivyObject&object{state: mixed, entry: mixed, tax_filing_period: mixed, is_locked: mixed, locked_fields: mixed, reason: mixed, way_forward: mixed})|null $books
 * @property (EnlivyObject&object{data: mixed})|null $charge_logs
 * @property (EnlivyObject&object{data: mixed})|null $contract
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $invoice_prefix
 * @property (EnlivyObject&object{data: mixed})|null $latest_charge_log
 * @property (EnlivyObject&object{data: mixed})|null $line_items
 * @property mixed $network_exchange
 * @property (EnlivyObject&object{currency: mixed, total: mixed, rate: mixed, rate_date: mixed, provider: mixed, frozen: mixed})|null $organization_currency_value
 * @property (EnlivyObject&object{data: mixed})|null $organization_tasks
 * @property (EnlivyObject&object{data: mixed})|null $parent_invoice
 * @property mixed $party_locales
 * @property (EnlivyObject&object{data: mixed})|null $proposal
 * @property (EnlivyObject&object{data: mixed})|null $receipts
 * @property (EnlivyObject&object{data: mixed})|null $receiver_user
 * @property (EnlivyObject&object{data: mixed})|null $receiver_user_address
 * @property (EnlivyObject&object{data: mixed})|null $reversal_invoices
 * @property (EnlivyObject&object{data: mixed})|null $sender_user
 * @property (EnlivyObject&object{currency: mixed, total: mixed, paid: mixed, due: mixed, covers_in_full: mixed, approximate: mixed, paid_at: mixed, parts: mixed})|null $settlement
 * @property mixed $tag_ids
 * @property (EnlivyObject&object{threshold: mixed, window: mixed, currency: mixed, limit: mixed, accumulated_before: mixed, invoice_amount: mixed, accumulated_with: mixed, standing: mixed, crosses: mixed, standing_takes_effect: mixed, remaining: mixed, proposes: mixed, unconvertible_currencies: mixed, legal_reference: mixed, measure: mixed, counted_on: mixed, not_checked: mixed})|null $tax_threshold
 * @property mixed $tax_treatment
 * @property (EnlivyObject&object{data: mixed})|null $taxes
 */
class Invoice extends ApiResource
{
    public const ?string OBJECT_NAME = 'invoice';
}
