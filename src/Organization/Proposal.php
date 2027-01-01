<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_project_id
 * @property string|null $organization_billing_package_id
 * @property string|null $organization_billing_package_payment_plan_id
 * @property string|null $organization_billing_package_subscription_term_id
 * @property string|null $access_token
 * @property string|null $portal_url
 * @property string $status
 * @property string|null $organization_prospect_id
 * @property string|null $organization_receiver_user_id
 * @property string|null $recipient_email
 * @property string|null $recipient_name
 * @property string|null $organization_sender_user_id
 * @property string|null $locale
 * @property array|null $locale_list
 * @property string $currency
 * @property string|null $billed_currency
 * @property string|null $exchange_rate_guarantee
 * @property array|null $allowed_currencies
 * @property EnlivyObject|array|null $settlement_previews
 * @property EnlivyObject|array{}|null $billed_conversion
 * @property bool $billed_currency_is_choosable
 * @property float $sub_total
 * @property float $discount
 * @property float $total
 * @property array|null $allowed_payment_methods
 * @property string|null $payment_method_kind
 * @property array|null $organization_bank_account_ids
 * @property string $outcome_mode
 * @property float|null $currency_conversion_fee
 * @property bool $is_expired
 * @property bool $has_unsigned_required_contracts
 * @property string $stage
 * @property bool|null $can_create_billing_schedule
 * @property string|null $sent_at
 * @property string|null $expires_at
 * @property string|null $expired_at
 * @property string|null $expired_by_user_id
 * @property string|null $viewed_at
 * @property string|null $accepted_at
 * @property string|null $rejected_at
 * @property string|null $organization_billing_schedule_id
 * @property string|null $organization_invoice_id
 * @property string|null $organization_proforma_invoice_id
 * @property EnlivyObject|array{}|null $note_lang_map
 * @property string|null $accepted_by_ip
 * @property string|null $accepted_by_user_agent
 * @property string|null $rejected_by_ip
 * @property string|null $rejected_by_user_agent
 * @property string|null $rejected_reason
 * @property string|null $created_by_user_id
 * @property string|null $deleted_by_user_id
 * @property string|null $deleted_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $billing_package
 * @property (EnlivyObject&object{data: mixed})|null $billing_package_payment_plan
 * @property (EnlivyObject&object{data: mixed})|null $billing_schedule
 * @property (EnlivyObject&object{data: mixed})|null $created_by_user
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $expired_by_user
 * @property (EnlivyObject&object{data: mixed})|null $invoice
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $payments
 * @property (EnlivyObject&object{data: mixed})|null $proforma_invoice
 * @property (EnlivyObject&object{data: mixed})|null $project
 * @property (EnlivyObject&object{data: mixed})|null $proposal_contracts
 * @property (EnlivyObject&object{data: mixed})|null $prospect
 * @property (EnlivyObject&object{data: mixed})|null $receiver_user
 * @property (EnlivyObject&object{data: mixed})|null $sender_user
 * @property (EnlivyObject&object{data: mixed})|null $stage_detail
 * @property (EnlivyObject&object{data: mixed})|null $subscription_term
 */
class Proposal extends ApiResource
{
    public const ?string OBJECT_NAME = 'proposal';
}
