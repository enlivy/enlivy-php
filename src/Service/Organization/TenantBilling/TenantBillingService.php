<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\TenantBilling;

use Enlivy\EnlivyObject;
use Enlivy\Organization\TenantBilling;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * Service for the tenant-billing system — how Enlivy charges a customer organization
 * for Feature Packs and Capacity Add-ons.
 *
 * @phpstan-type PreviewFields array{
 *     changes: array<array{
 *         type: 'purchase_pack'|'cancel_pack'|'set_addon_tier'|'set_addon_quantity'
 *             |\Enlivy\Enums\TenantBilling\ChangeSetTypes,
 *         pack_slug?: 'invoicing'|'banking'|'contracts'|'billing_schedules'|'sales'|'sales_engagement'|'guidelines'
 *             |'playbooks'|'reports'|'custom_domain'|'payroll'|'helpdesk'|'accounting'|null,
 *         pack_tier?: 'none'|'standard'|'unlimited'|\Enlivy\Enums\TenantBilling\FeaturePackTiers|null,
 *         addon_slug?: 'ai'|'storage'|'translations'|'bank_connections'|'helpdesk_seats'
 *             |\Enlivy\Enums\TenantBilling\CapacityAddons|null,
 *         tier?: 'none'|'tier_1'|'tier_2'|'tier_3'|\Enlivy\Enums\TenantBilling\AddonTiers|null,
 *         quantity?: int|null,
 *         immediate?: bool|null,
 *     }>,
 *     billing_cycle?: 'monthly'|'yearly'|\Enlivy\Enums\TenantBilling\BillingCycles|null,
 *     organization_id?: string|null,
 * }
 */
class TenantBillingService extends AbstractService
{
    use HasIncludes;

    protected const string RESOURCE = 'tenant-billing';
    protected const ?string RESOURCE_CLASS = TenantBilling::class;

    public const array AVAILABLE_INCLUDES = [
        'billing_schedule',
        'credits',
        'usage_stats',
    ];

    /**
     * The catalog of available feature packs and capacity add-ons (pricing, caps, currencies).
     *
     * @param array{currency?: string, organization_id?: string|null} $params What to send:
     * - `currency`: the currency of the prices; that of the organization when you send none
     */
    public function catalog(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/catalog'), $params, $opts, EnlivyObject::class);
    }

    /**
     * The organization's current tenant-billing state (active packs/addons, trial, cycle).
     *
     * @param array{organization_id?: string|null} $params
     */
    public function state(array $params = [], ?RequestOptions $opts = null): TenantBilling
    {
        $this->validateIncludes($params, []);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TenantBilling */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/state'), $params, $opts);
    }

    /**
     * The Enlivy Subscription terms / tax structure applicable to this organization.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function terms(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/terms'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Current metered usage versus the caps granted by the active packs/addons.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function usage(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/usage'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Preview the price/proration impact of a pack/addon change without applying it.
     *
     * @param PreviewFields $params In some cases:
     * - `changes.*.pack_slug` is required when `type` is `purchase_pack`, and required when `type` is `cancel_pack`
     * - `changes.*.addon_slug` is required when `type` is `set_addon_tier`, and required when `type` is
     *   `set_addon_quantity`
     * - `changes.*.tier` is required when `type` is `set_addon_tier`
     * - `changes.*.quantity` is required when `type` is `set_addon_quantity`
     */
    public function preview(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/preview'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Apply a pack/addon/billing-cycle change to the organization's subscription.
     *
     * @param PreviewFields $params In some cases:
     * - `changes.*.pack_slug` is required when `type` is `purchase_pack`, and required when `type` is `cancel_pack`
     * - `changes.*.addon_slug` is required when `type` is `set_addon_tier`, and required when `type` is
     *   `set_addon_quantity`
     * - `changes.*.tier` is required when `type` is `set_addon_tier`
     * - `changes.*.quantity` is required when `type` is `set_addon_quantity`
     */
    public function apply(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/apply'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Who the Enlivy subscription is billed to. `effective` resolves the identity actually used,
     * whether or not an override is set.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function billingIdentity(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/billing-identity'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Override the billed identity. A null `custom_identity_name` clears the override and returns
     * billing to the operating organization.
     *
     * @param array{
     *     custom_identity_name: string|null,
     *     custom_identity_email_address?: string|null,
     *     custom_identity_country_code?: string|null,
     *     custom_identity_organization_type?: string|null,
     *     custom_identity_organization_information?: array<mixed>|null,
     *     custom_identity_address_line_1?: string|null,
     *     custom_identity_address_city?: string|null,
     *     custom_identity_address_iso_3166?: string|null,
     *     custom_identity_address_zip_code?: string|null,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `custom_identity_country_code`, `custom_identity_address_line_1`, `custom_identity_address_city`,
     *   `custom_identity_address_iso_3166` and `custom_identity_address_zip_code` are required with
     *   `custom_identity_name`
     */
    public function updateBillingIdentity(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . '/billing-identity'), $params, $opts, EnlivyObject::class);
    }
}
