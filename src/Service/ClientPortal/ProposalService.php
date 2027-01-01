<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Proposal;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Util\RequestOptions;

class ProposalService extends AbstractPortalService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = Proposal::class;

    public const array AVAILABLE_INCLUDES = [
        'billing_package',
        'subscription_term',
        'payments',
        'payments.line_items',
        'proposal_contracts',
        'stage_detail',
        'invoice',
        'proforma_invoice',
        'receiver_user',
        'sender_user',
    ];

    public const array AVAILABLE_FILTERS = [];

    /**
     * @param array{
     *     limit?: int,
     *     page?: int,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<Proposal>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params);
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Proposal> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'proposals'), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Proposal
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Proposal */
        return $this->request('GET', $this->portalPath($orgId, "proposals/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     billed_currency?: string|null,
     *     displayed_amount?: int|float|string|null,
     *     organization_id?: string|null,
     * } $params
     */
    public function accept(string $id, array $params = [], ?RequestOptions $opts = null): Proposal
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Proposal */
        return $this->request('POST', $this->portalPath($orgId, "proposals/{$this->segment($id)}/accept"), $params, $opts);
    }

    /**
     * Re-quote the held conversion for a proposal that settles in a currency other than its own.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function refreshConversion(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->portalPath($orgId, "proposals/{$this->segment($id)}/refresh-conversion"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function reject(string $id, array $params = [], ?RequestOptions $opts = null): Proposal
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Proposal */
        return $this->request('POST', $this->portalPath($orgId, "proposals/{$this->segment($id)}/reject"), $params, $opts);
    }

    /**
     * Pay the first payment of an accepted proposal. A card answers `payment_method_kind`, `payment_provider`
     * and what Stripe.js confirms; a bank transfer answers `payment_method_kind` and the transfer instructions.
     *
     * @param array{
     *     payment_method_kind: 'bank_transfer'|'card'|\Enlivy\Enums\Proposal\PaymentMethodKind,
     *     organization_user_payment_method_id?: string|null,
     *     organization_id?: string|null,
     * } $params
     */
    public function pay(string $id, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->portalPath($orgId, "proposals/{$this->segment($id)}/pay"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{payment_intent_id: string, organization_id?: string|null} $params */
    public function confirmPayment(string $id, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->portalPath($orgId, "proposals/{$this->segment($id)}/confirm-payment"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function paymentInstructions(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->portalPath($orgId, "proposals/{$this->segment($id)}/payment-instructions"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function invoicePreview(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->portalPath($orgId, "proposals/{$this->segment($id)}/invoice-preview"), $params, $opts, EnlivyObject::class);
    }
}
