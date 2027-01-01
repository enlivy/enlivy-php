<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * Represents a Billing Package Subscription Term Item — per-(term, group item) availability and pricing.
 *
 * `prices` is read back as a currency-keyed map of amounts,
 * e.g. `{"EUR": {"price": 59, "discount": 5}}`; on write it is a list
 * of `{currency, price, discount}` rows nested under the package request.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $organization_billing_package_subscription_term_id
 * @property string $organization_billing_package_group_item_id
 * @property bool $is_available
 * @property EnlivyObject|array|null $prices
 * @property string|null $unit_code
 * @property EnlivyObject|array{}|null $invoice_schema_map
 * @property string|null $deleted_by_user_id
 * @property string|null $deleted_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $group_item
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $subscription_term
 */
class BillingPackageSubscriptionTermItem extends ApiResource
{
    public const ?string OBJECT_NAME = 'subscription_term_item';
}
