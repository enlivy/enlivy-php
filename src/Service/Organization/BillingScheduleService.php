<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\BillingSchedule;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasImports;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * @method BillingSchedule restore(string $id, array $params = [], ?RequestOptions $opts = null)
 */
class BillingScheduleService extends AbstractService
{
    use HasRestore;
    use HasImports;
    use HasEventTrails;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'billing-schedules';
    protected const ?string RESOURCE_CLASS = BillingSchedule::class;

    public const array AVAILABLE_INCLUDES = [
        'sender_user',
        'receiver_user',
        'contract',
        'billing_package',
        'subscription_term',
        'deleted_by_user',
        'payments',
        'phases',
        'organization_user_payment_method',
        'next_payment',
        'payments.invoice',
        'payments.receipt',
        'payments.payslip',
    ];

    public const array LIST_INCLUDES = [
        'sender_user',
        'receiver_user',
        'contract',
        'billing_package',
        'subscription_term',
        'deleted_by_user',
        'payments',
        'phases',
        'organization_user_payment_method',
    ];

    public const array AVAILABLE_FILTERS = [
        'status',
        'status_not',
        'direction',
        'organization_sender_user_id',
        'organization_receiver_user_id',
        'organization_user_id',
        'organization_contract_id',
        'organization_bank_account_id',
        'subscription_only',
        'exclude_tenant_billing',
        'starts_at_from',
        'starts_at_to',
        'ends_at_from',
        'ends_at_to',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
        'name',
        'status_group',
        'frequency',
        'organization_billing_package_id',
        'organization_billing_package_subscription_term_id',
        'product_ids',
        'ends_within_last_days',
        'cancelled_within_last_days',
    ];

    /**
     * @return Collection<BillingSchedule>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<BillingSchedule> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): BillingSchedule
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    /**
     * Composes an explicit schedule only. To create one from a subscription
     * billing package use {@see self::fromBillingPackage()} — the package fields
     * (`organization_billing_package_id`, `organization_billing_package_subscription_term_id`,
     * `selected_group_items`, `start_at`) are rejected on this endpoint.
     *
     * A schedule created already `active` and due has its first cycle billed
     * inline; the charge outcome is on the response meta — see
     * {@see self::fromBillingPackage()} for how to read it.
     */
    public function create(array $params, ?RequestOptions $opts = null): BillingSchedule
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * Create a billing schedule from a subscription billing package.
     *
     * The package owns the composition. Send `organization_billing_package_id`,
     * an optional `organization_billing_package_subscription_term_id` (cadence
     * variant; omitted = the package default), and optional `selected_group_items`
     * (`[['id' => '…', 'quantity' => 1], …]`). `start_at` anchors the first cycle
     * (omit or send `null` to start now). `phases`, `payments`, `direction` and
     * `management_type` are not accepted here — the package forces them.
     *
     * When the schedule is created `active` and already due, the first cycle is
     * billed inline. The created BillingSchedule is returned; the charge outcome
     * rides on the response meta:
     *
     *   $schedule = $client->billingSchedules->fromBillingPackage([...]);
     *   $meta = $schedule->lastResponse()?->json['meta'] ?? [];
     *   $meta['charge_result']['status'] ?? null;  // succeeded | requires_action | failed | already_paid
     *   $meta['charge_result']['next_action_url'] ?? null;  // the approval link already emailed to the customer
     *   $meta['invoice_id'] ?? null;  // the invoice the first cycle generated
     *
     * `charge_result` is null when nothing was billed (schedule not active, starts
     * in the future, or the billing-schedules feature is inactive).
     */
    public function fromBillingPackage(array $params, ?RequestOptions $opts = null): BillingSchedule
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/from-billing-package'), $params, $opts);
    }

    public function update(string $id, array $params, ?RequestOptions $opts = null): BillingSchedule
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): BillingSchedule
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$id}"), $params, $opts);
    }

    public function reconfigure(string $id, array $params, ?RequestOptions $opts = null): BillingSchedule
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$id}/reconfigure"), $params, $opts);
    }

    // Returns the proration/charge preview (not a billing schedule); apply with reconfigure().
    public function previewReconfigure(string $id, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/preview-reconfigure"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Move a schedule a payment provider charges over to Enlivy, which charges
     * `organization_user_payment_method_id` from the next cycle on. Refused with `409`
     * `billing_schedule_migration_refused` while anything stands in the way.
     */
    public function migrate(string $id, array $params, ?RequestOptions $opts = null): BillingSchedule
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/migrate"), $params, $opts);
    }

    /**
     * Takes the parameters of `migrate()` and writes nothing. Answers `payment_provider`,
     * `next_payment_create_at`, `next_payment_total`, `last_payment_total`, `currency` and `blockers`,
     * values of `Enums\BillingSchedule\MigrationBlockers`; empty when the schedule can be migrated.
     */
    public function previewMigrate(string $id, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/preview-migrate"), $params, $opts, EnlivyObject::class);
    }

    public function pause(string $id, array $params = [], ?RequestOptions $opts = null): BillingSchedule
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/pause"), $params, $opts);
    }

    public function resume(string $id, array $params = [], ?RequestOptions $opts = null): BillingSchedule
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/resume"), $params, $opts);
    }

    /**
     * Cancels at the end of the paid period; the schedule stays active until `cancel_effective_at`. One still
     * `awaiting_payment` is cancelled at once.
     */
    public function cancel(string $id, array $params = [], ?RequestOptions $opts = null): BillingSchedule
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$id}/cancel"), $params, $opts);
    }
}
