<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $organization_project_id
 * @property string $alias
 * @property EnlivyObject|array{} $name_lang_map
 * @property EnlivyObject|array{}|null $description_lang_map
 * @property string $locale
 * @property array $locale_list
 * @property string $type
 * @property bool $is_active
 * @property bool $customer_can_reconfigure
 * @property bool $customer_can_cancel
 * @property bool $customer_can_pause
 * @property string $portal_discovery_mode
 * @property string $outcome_mode
 * @property string|null $portal_url
 * @property bool $is_expired
 * @property bool $is_available
 * @property string|null $expires_at
 * @property string|null $expired_at
 * @property string|null $expired_by_user_id
 * @property int|null $proposal_valid_for_seconds
 * @property array|null $allowed_payment_methods
 * @property array|null $organization_bank_account_ids
 * @property string|null $currency
 * @property array|null $currency_list
 * @property array $available_currencies
 * @property float|null $currency_conversion_fee
 * @property string $exchange_rate_guarantee
 * @property string|null $created_by_user_id
 * @property string|null $deleted_by_user_id
 * @property string|null $deleted_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $contract_templates
 * @property (EnlivyObject&object{data: mixed})|null $created_by_user
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $expired_by_user
 * @property (EnlivyObject&object{data: mixed})|null $groups
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $payment_plans
 * @property (EnlivyObject&object{data: mixed})|null $project
 * @property (EnlivyObject&object{data: mixed})|null $subscription_terms
 */
class BillingPackage extends ApiResource
{
    public const ?string OBJECT_NAME = 'billing_package';
}
