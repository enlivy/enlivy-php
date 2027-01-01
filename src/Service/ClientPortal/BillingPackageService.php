<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\BillingPackage;
use Enlivy\Organization\Proposal;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Util\RequestOptions;

class BillingPackageService extends AbstractPortalService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = BillingPackage::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'project',
        'groups',
        'payment_plans',
        'subscription_terms',
        'contract_templates',
        'created_by_user',
        'deleted_by_user',
        'expired_by_user',
    ];

    public const array CLAIM_INCLUDES = ProposalService::AVAILABLE_INCLUDES;

    public const array AVAILABLE_FILTERS = [];

    /**
     * @param array{
     *     limit?: int,
     *     page?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<BillingPackage>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<BillingPackage> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'billing-packages'), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): BillingPackage
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var BillingPackage */
        return $this->request('GET', $this->portalPath($orgId, "billing-packages/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_billing_package_payment_plan_id?: string|null,
     *     organization_billing_package_subscription_term_id?: string|null,
     *     selected_group_items?: array<array{id: string, quantity?: int|null}>|null,
     *     line_quantities?: array<array{id: string, quantity: int}>|null,
     *     include?: string|array<value-of<self::CLAIM_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `organization_billing_package_payment_plan_id` is required for a `one_time` package, and refused for a
     *   subscription package
     */
    public function claim(string $id, array $params = [], ?RequestOptions $opts = null): Proposal
    {
        $this->validateIncludes($params, self::CLAIM_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Proposal */
        return $this->request('POST', $this->portalPath($orgId, "billing-packages/{$this->segment($id)}/claim"), $params, $opts, Proposal::class);
    }

    /**
     * Open a checkout session bought by the signed-in customer, for packages that allow it. The browser's token
     * is on the response meta as `client_token`, shown once: hand it to the browser that runs the checkout, which
     * sends it as `X-Enlivy-Checkout-Session-Token`.
     *
     * @param array{
     *     organization_billing_package_subscription_term_id?: string|null,
     *     organization_billing_package_payment_plan_id?: string|null,
     *     line_quantities?: array<array{id: string, quantity: int}>|null,
     *     selected_group_items?: array<array{id: string, quantity?: int|null}>|null,
     *     currency?: string|null,
     *     source_channel?: string|null,
     *     source_medium?: string|null,
     *     source_campaign?: string|null,
     *     source_term?: string|null,
     *     source_content?: string|null,
     *     source_click_id?: string|null,
     *     organization_id?: string|null,
     * } $params
     */
    public function openCheckoutSession(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->portalPath($orgId, "billing-packages/{$this->segment($id)}/checkout-session"), $params, $opts, EnlivyObject::class);
    }
}
