<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_billing_package_id
 * @property string|null $organization_billing_package_subscription_term_id
 * @property string $organization_sender_user_id
 * @property string|null $organization_receiver_user_id
 * @property string|null $organization_contract_id
 * @property string|null $organization_bank_account_id
 * @property EnlivyObject|array{}|null $name_lang_map
 * @property EnlivyObject|array{}|null $note_lang_map
 * @property string $direction
 * @property string $status
 * @property string|null $payment_method
 * @property string|null $invoice_issue_trigger
 * @property string|null $currency
 * @property float|null $total
 * @property float|null $paid_total
 * @property string|null $next_payment_create_at
 * @property string|null $last_payment_created_at
 * @property string|null $starts_at
 * @property string|null $ends_at
 * @property string|null $cancel_effective_at
 * @property string|null $organization_user_payment_method_id
 * @property string|null $payment_provider_billing_reference
 * @property string|null $management_type
 * @property bool|null $is_email_notifications_active
 * @property bool|null $customer_can_reconfigure
 * @property bool|null $customer_can_cancel
 * @property bool|null $customer_can_pause
 * @property string|null $email_notifications_to
 * @property array|null $email_notifications_cc
 * @property EnlivyObject|null $effective_email_notifications_preferences
 * @property EnlivyObject|null $email_notifications_preferences
 * @property int|null $proforma_days_before
 * @property string|null $renewal_policy
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property (EnlivyObject&object{data: mixed})|null $billing_package
 * @property (EnlivyObject&object{data: mixed})|null $contract
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{payment_at: mixed, currency: mixed, sub_total: mixed, tax_total: mixed, total: mixed})|null $next_payment
 * @property (EnlivyObject&object{data: mixed})|null $organization_user_payment_method
 * @property (EnlivyObject&object{data: mixed})|null $payments
 * @property (EnlivyObject&object{data: mixed})|null $phases
 * @property (EnlivyObject&object{data: mixed})|null $receiver_user
 * @property (EnlivyObject&object{data: mixed})|null $sender_user
 * @property (EnlivyObject&object{data: mixed})|null $subscription_term
 */
class BillingSchedule extends ApiResource
{
    public const ?string OBJECT_NAME = 'billing_schedule';
}
