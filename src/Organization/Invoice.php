<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $object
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
 * @property bool $will_number_be_auto_assigned
 * @property string $formatted_number
 * @property string $status
 * @property string $source
 * @property string $type
 * @property string|null $payment_method
 * @property string|null $delivery_method
 * @property array|null $delivery_method_information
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
 * @property array|null $note_lang_map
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
 * @property array|null $receiver_information
 * @property array|null $receiver_organization_information
 * @property string|null $receiver_country_code
 * @property array|null $sender_information
 * @property array|null $sender_organization_information
 * @property string|null $sender_country_code
 * @property bool $is_tax_charged
 * @property bool $is_downloadable
 * @property string|null $file_extension
 * @property array|null $bank_account_payment_qr_types
 * @property EnlivyObject|null $books
 * @property string|null $line_items_added_at
 * @property string|null $organization_cash_register_z_report_id
 * @property bool|null $sender_applies_cash_accounting
 * @property string|null $sender_cash_accounting_source
 * @property string|null $tax_total_source
 * @property string $created_at
 * @property string $updated_at
 * @property string|null $deleted_at
 * @property string|null $organization_user_payment_method_id
 * @property string|null $payment_provider_reference
 * @property string|null $charge_first_failed_at Present only on API-charged invoices
 * @property int|null $charge_retry_count Present only on API-charged invoices
 * @property string|null $next_charge_retry_at Present only on API-charged invoices
 * @property string|null $charge_retry_exhausted_at Present only on API-charged invoices
 */
class Invoice extends ApiResource
{
    public const ?string OBJECT_NAME = 'invoice';
}
