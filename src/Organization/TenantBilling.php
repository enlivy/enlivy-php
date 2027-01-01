<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * Represents the Tenant Billing state for an organization in the Enlivy API.
 *
 * The 1:1 row through which Enlivy charges a customer organization for Feature Packs
 * and Capacity Add-ons (the SaaS-subscription side, billed by Enlivy SRL).
 *
 * @property string|null $id
 * @property string|null $organization_id
 * @property string|null $billing_cycle One of: monthly, yearly
 * @property string|null $trial_used_at
 * @property string|null $trial_ends_at
 * @property bool $trial_window_shortened
 * @property int $trial_full_window_days
 * @property bool $in_trial
 * @property bool|null $is_billable Of `state()`: false for an organization Enlivy does not bill, such as a sandbox
 * @property string|null $billing_schedule_id
 * @property array $feature_pack_subscriptions
 * @property array $capacity_addon_subscriptions
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $billing_schedule
 * @property (EnlivyObject&object{data: mixed})|null $credits
 * @property (EnlivyObject&object{data: mixed})|null $usage_stats
 */
class TenantBilling extends ApiResource
{
    public const ?string OBJECT_NAME = 'tenant_billing';
}
