<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\BillingSchedule;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type ReconfigureFields array{
 *     selected_group_items?: array<array{id: string, quantity?: int|null}>|null,
 *     organization_id?: string|null,
 * }
 */
class BillingScheduleService extends AbstractPortalService
{
    use HasFilters;
    use HasIncludes;

    protected const ?string RESOURCE_CLASS = BillingSchedule::class;

    public const array AVAILABLE_INCLUDES = [
        'phases',
        'payments',
        'sender_user',
        'receiver_user',
        'subscription_term',
        'payments.invoice',
        'payments.receipt',
        'payments.payslip',
    ];

    public const array AVAILABLE_FILTERS = [
        'name',
        'status',
        'status_group',
        'direction',
        'organization_sender_user_id',
        'organization_receiver_user_id',
        'organization_contract_id',
        'organization_bank_account_id',
        'subscription_only',
        'starts_at_from',
        'starts_at_to',
        'ends_at_from',
        'ends_at_to',
        'ends_within_last_days',
        'cancelled_within_last_days',
        'product_ids',
        'frequency',
        'organization_billing_package_subscription_term_id',
        'organization_billing_package_id',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
    ];

    /**
     * @param array{
     *     name?: string,
     *     status?: 'pending'|'active'|'payment_method_required'|'payment_failed'|'paused'|'awaiting_payment'|'completed'
     *         |'cancelled'|\Enlivy\Enums\BillingSchedule\Statuses,
     *     status_group?: 'ongoing'|'payment_issue'|'ended'|\Enlivy\Enums\BillingSchedule\StatusGroups|array<'ongoing'
     *         |'payment_issue'|'ended'|\Enlivy\Enums\BillingSchedule\StatusGroups>,
     *     ids?: string|array<string>,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     organization_contract_id?: string,
     *     organization_bank_account_id?: string,
     *     subscription_only?: bool,
     *     starts_at_from?: string,
     *     starts_at_to?: string,
     *     ends_at_from?: string,
     *     ends_at_to?: string,
     *     ends_within_last_days?: int,
     *     cancelled_within_last_days?: int,
     *     product_ids?: string|array<string>,
     *     frequency?: 'weekly'|'biweekly'|'monthly'|'every_3_months'|'every_6_months'|'yearly'
     *         |\Enlivy\Enums\BillingSchedule\PhaseFrequency|array<'weekly'|'biweekly'|'monthly'|'every_3_months'
     *         |'every_6_months'|'yearly'|\Enlivy\Enums\BillingSchedule\PhaseFrequency>,
     *     organization_billing_package_subscription_term_id?: string,
     *     organization_billing_package_id?: string|null,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<BillingSchedule>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<BillingSchedule> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'billing-schedules'), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): BillingSchedule
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var BillingSchedule */
        return $this->request('GET', $this->portalPath($orgId, "billing-schedules/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_user_payment_method_id: string, organization_id?: string|null} $params */
    public function changePaymentMethod(string $id, array $params, ?RequestOptions $opts = null): BillingSchedule
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var BillingSchedule */
        return $this->request('PUT', $this->portalPath($orgId, "billing-schedules/{$this->segment($id)}/payment-method"), $params, $opts);
    }

    /** @param array{reason?: string|null, organization_id?: string|null} $params */
    public function cancel(string $id, array $params = [], ?RequestOptions $opts = null): BillingSchedule
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var BillingSchedule */
        return $this->request('POST', $this->portalPath($orgId, "billing-schedules/{$this->segment($id)}/cancel"), $params, $opts);
    }

    /**
     * @param ReconfigureFields $params Rows already stored:
     * - `selected_group_items`: what you send takes the place of every stored row, so send them all. Left out, the
     *   stored ones are removed
     */
    public function reconfigure(string $id, array $params, ?RequestOptions $opts = null): BillingSchedule
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var BillingSchedule */
        return $this->request('PUT', $this->portalPath($orgId, "billing-schedules/{$this->segment($id)}/reconfigure"), $params, $opts);
    }

    // Returns the proration/charge preview (not a billing schedule); apply with reconfigure().
    /** @param ReconfigureFields $params */
    public function previewReconfigure(string $id, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->portalPath($orgId, "billing-schedules/{$this->segment($id)}/preview-reconfigure"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function pause(string $id, array $params = [], ?RequestOptions $opts = null): BillingSchedule
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var BillingSchedule */
        return $this->request('POST', $this->portalPath($orgId, "billing-schedules/{$this->segment($id)}/pause"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function resume(string $id, array $params = [], ?RequestOptions $opts = null): BillingSchedule
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var BillingSchedule */
        return $this->request('POST', $this->portalPath($orgId, "billing-schedules/{$this->segment($id)}/resume"), $params, $opts);
    }
}
