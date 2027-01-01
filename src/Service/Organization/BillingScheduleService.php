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
 * @phpstan-type SelectedGroupItemFields array{
 *     id: string,
 *     quantity?: int|null,
 *     price_override?: int|float|string|null,
 *     pricing_currency?: string|null,
 * }
 * @phpstan-type CustomLineItemFields array{
 *     name_lang_map?: array<string, mixed>|null,
 *     unit_code?: string|null,
 *     organization_product_id?: string|null,
 *     organization_tax_class_id?: string|null,
 *     type?: string|null,
 *     quantity?: int|float|string|null,
 *     price: int|float|string,
 *     discount?: int|float|string|null,
 *     pricing_currency?: string|null,
 * }
 * @phpstan-type ImportFields array{
 *     type: 'stripe_subscriptions'|'stripe_subscription_invoices',
 *     organization_bank_account_id: string,
 *     date_from?: string|null,
 *     organization_bank_account_id_by_currency?: array<string>|null,
 *     organization_sender_user_id?: string|null,
 *     organization_id?: string|null,
 * }
 */
class BillingScheduleService extends AbstractService
{
    use HasRestore;
    /** @use HasImports<ImportFields> */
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
     * @param array{
     *     deleted?: -1|0|1,
     *     name?: string,
     *     status?: 'pending'|'active'|'payment_method_required'|'payment_failed'|'paused'|'awaiting_payment'|'completed'
     *         |'cancelled'|\Enlivy\Enums\BillingSchedule\Statuses,
     *     status_group?: 'ongoing'|'payment_issue'|'ended'|\Enlivy\Enums\BillingSchedule\StatusGroups|array<'ongoing'
     *         |'payment_issue'|'ended'|\Enlivy\Enums\BillingSchedule\StatusGroups>,
     *     ids?: array<string>,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     organization_user_id?: string,
     *     status_not?: 'pending'|'active'|'payment_method_required'|'payment_failed'|'paused'|'awaiting_payment'
     *         |'completed'|'cancelled'|\Enlivy\Enums\BillingSchedule\Statuses,
     *     organization_contract_id?: string,
     *     organization_bank_account_id?: string,
     *     subscription_only?: bool,
     *     exclude_tenant_billing?: bool,
     *     starts_at_from?: string,
     *     starts_at_to?: string,
     *     ends_at_from?: string,
     *     ends_at_to?: string,
     *     ends_within_last_days?: int,
     *     cancelled_within_last_days?: int,
     *     product_ids?: string|array<string>,
     *     frequency?: array<'weekly'|'biweekly'|'monthly'|'every_3_months'|'every_6_months'|'yearly'
     *         |\Enlivy\Enums\BillingSchedule\PhaseFrequency>,
     *     organization_billing_package_subscription_term_id?: string,
     *     organization_billing_package_id?: string|null,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::LIST_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both ends of a range, or neither: one alone is refused. They are `starts_at_from` and `starts_at_to`,
     *   `ends_at_from` and `ends_at_to`, `created_at_from` and `created_at_to`, `updated_at_from` and `updated_at_to`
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

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): BillingSchedule
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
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
     *
     * @param array{
     *     organization_sender_user_id: string,
     *     organization_receiver_user_id: string,
     *     direction: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     status: 'pending'|'active'|'payment_method_required'|'payment_failed'|'paused'|'completed'|'cancelled'
     *         |\Enlivy\Enums\BillingSchedule\Statuses,
     *     management_type: 'stripe_hosted'|'app_managed'|\Enlivy\Enums\BillingSchedule\ManagementTypes,
     *     name_lang_map?: array<string, mixed>|null,
     *     note_lang_map?: array<string, mixed>|null,
     *     organization_contract_id?: string|null,
     *     organization_bank_account_id?: string|null,
     *     payment_method?: 'bank_transfer'|'card_payment'|'stripe_card_payment'|'paypal'|'cash'|'paid_by_personal_funds'
     *         |\Enlivy\Enums\PaymentMethod,
     *     invoice_issue_trigger?: 'on_generation'|'on_payment'|\Enlivy\Enums\BillingSchedule\InvoiceIssueTrigger,
     *     renewal_policy?: 'on_cycle_date'|'from_payment_date'|\Enlivy\Enums\BillingSchedule\RenewalPolicy,
     *     proforma_days_before?: int|null,
     *     currency?: string,
     *     payment_provider_billing_reference?: string|null,
     *     organization_user_payment_method_id?: string|null,
     *     is_email_notifications_active?: bool,
     *     email_notifications_preferences?: array{payment_upcoming?: bool}|null,
     *     customer_can_reconfigure?: bool|null,
     *     customer_can_cancel?: bool|null,
     *     customer_can_pause?: bool|null,
     *     email_notifications_to?: string|null,
     *     email_notifications_cc?: array<string|null>|null,
     *     payments?: array<array{
     *         organization_contract_id?: string|null,
     *         organization_payment_entity_type?: string,
     *         organization_payment_entity_id?: string,
     *         status?: 'draft'|'awaiting_payment'|'overdue'|'paid'|'dismissed'
     *             |\Enlivy\Enums\BillingSchedule\ScheduledPaymentStatuses,
     *         currency?: string,
     *         sub_total?: int|float|string,
     *         discount?: int|float|string,
     *         tax_total?: int|float|string,
     *         total?: int|float|string,
     *         issued_at?: string|null,
     *         due_at?: string|null,
     *         paid_at?: string|null,
     *         payment_provider_billing_reference?: string|null,
     *     }>,
     *     phases?: array<array{
     *         name_lang_map?: array<string, mixed>|null,
     *         description_lang_map?: array<string, mixed>|null,
     *         frequency?: 'weekly'|'biweekly'|'monthly'|'every_3_months'|'every_6_months'|'yearly'
     *             |\Enlivy\Enums\BillingSchedule\PhaseFrequency|null,
     *         execute_after: string,
     *         max_occurrences?: int|null,
     *         organization_invoice_prefix_id?: string|null,
     *         due_date_type?: 'immediate'|'end_of_month'|'custom_days'|\Enlivy\Enums\Invoice\DueDateType|null,
     *         due_date_days?: int|null,
     *         order?: int,
     *         line_items?: array<array{
     *             name_lang_map?: array<string, mixed>,
     *             description_lang_map?: array<string, mixed>|null,
     *             unit_code?: string|null,
     *             organization_product_id?: string|null,
     *             type?: string|null,
     *             invoice_schema_map?: array{classification_identifier_cpv?: string|null}|null,
     *             quantity?: int|float|string,
     *             price?: int|float|string,
     *             discount?: int|float|string,
     *             organization_tax_class_id?: string|null,
     *             order?: int,
     *             pricing_currency?: string|null,
     *             pricing_currency_conversion_fee?: int|float|string|null,
     *         }>,
     *     }>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `payments.*.organization_payment_entity_type` is required with `organization_payment_entity_id`
     * - `payments.*.status` is required without `organization_payment_entity_id`, and refused with
     *   `organization_payment_entity_id`
     * - `phases.*.due_date_days` is required when `due_date_type` is `custom_days`
     * - `phases.*.line_items.*.name_lang_map` is required without `organization_product_id`
     * - `renewal_policy` is `on_cycle_date` alone for an inbound schedule or one a saved payment method pays
     * - `proforma_days_before` is refused for an inbound schedule or one a saved payment method pays
     * - `payment_provider_billing_reference` is refused unless `payment_method` is `stripe_card_payment`
     * - `organization_user_payment_method_id` is a payment method of `organization_receiver_user_id`
     * - `payments.*.issued_at`, `payments.*.due_at` and `payments.*.paid_at` are refused with
     *   `organization_payment_entity_id`
     * - `phases` is refused when `management_type` is `stripe_hosted`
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
     *
     * @param array{
     *     organization_billing_package_id: string,
     *     organization_sender_user_id: string,
     *     organization_receiver_user_id: string,
     *     status: 'pending'|'active'|\Enlivy\Enums\BillingSchedule\Statuses,
     *     organization_billing_package_subscription_term_id?: string|null,
     *     selected_group_items?: array<array{id: string, quantity?: int|null}>|null,
     *     organization_user_payment_method_id?: string|null,
     *     payment_method?: 'bank_transfer'|'card_payment'|'stripe_card_payment'|'paypal'|'cash'|'paid_by_personal_funds'
     *         |\Enlivy\Enums\PaymentMethod,
     *     currency?: string|null,
     *     start_at?: string|null,
     *     organization_contract_id?: string|null,
     *     organization_bank_account_id?: string|null,
     *     name_lang_map?: array<string, mixed>|null,
     *     note_lang_map?: array<string, mixed>|null,
     *     is_email_notifications_active?: bool,
     *     email_notifications_preferences?: array{payment_upcoming?: bool}|null,
     *     customer_can_reconfigure?: bool|null,
     *     customer_can_cancel?: bool|null,
     *     customer_can_pause?: bool|null,
     *     email_notifications_to?: string|null,
     *     email_notifications_cc?: array<string|null>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function fromBillingPackage(array $params, ?RequestOptions $opts = null): BillingSchedule
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/from-billing-package'), $params, $opts);
    }

    /**
     * @param array{
     *     name_lang_map?: array<string, mixed>|null,
     *     note_lang_map?: array<string, mixed>|null,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     organization_contract_id?: string|null,
     *     organization_bank_account_id?: string|null,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     status?: 'pending'|'active'|'payment_method_required'|'payment_failed'|'paused'|'awaiting_payment'|'completed'
     *         |'cancelled'|\Enlivy\Enums\BillingSchedule\Statuses,
     *     payment_method?: 'bank_transfer'|'card_payment'|'stripe_card_payment'|'paypal'|'cash'|'paid_by_personal_funds'
     *         |\Enlivy\Enums\PaymentMethod,
     *     invoice_issue_trigger?: 'on_generation'|'on_payment'|\Enlivy\Enums\BillingSchedule\InvoiceIssueTrigger,
     *     renewal_policy?: 'on_cycle_date'|'from_payment_date'|\Enlivy\Enums\BillingSchedule\RenewalPolicy,
     *     proforma_days_before?: int|null,
     *     currency?: string,
     *     payment_provider_billing_reference?: string|null,
     *     organization_user_payment_method_id?: string|null,
     *     management_type?: 'stripe_hosted'|'app_managed'|\Enlivy\Enums\BillingSchedule\ManagementTypes,
     *     organization_billing_package_id?: string|null,
     *     is_email_notifications_active?: bool,
     *     email_notifications_preferences?: array{payment_upcoming?: bool}|null,
     *     customer_can_reconfigure?: bool|null,
     *     customer_can_cancel?: bool|null,
     *     customer_can_pause?: bool|null,
     *     email_notifications_to?: string|null,
     *     email_notifications_cc?: array<string|null>|null,
     *     payments?: array<array{
     *         id?: string|null,
     *         organization_contract_id?: string|null,
     *         organization_payment_entity_type?: string,
     *         organization_payment_entity_id?: string|null,
     *         status?: 'draft'|'awaiting_payment'|'overdue'|'paid'|'dismissed'
     *             |\Enlivy\Enums\BillingSchedule\ScheduledPaymentStatuses,
     *         currency?: string,
     *         sub_total?: int|float|string,
     *         discount?: int|float|string,
     *         tax_total?: int|float|string,
     *         total?: int|float|string,
     *         issued_at?: string|null,
     *         due_at?: string|null,
     *         paid_at?: string|null,
     *         payment_provider_billing_reference?: string|null,
     *         _deleted?: bool,
     *     }>,
     *     phases?: array<array{
     *         name_lang_map?: array<string, mixed>|null,
     *         description_lang_map?: array<string, mixed>|null,
     *         frequency?: 'weekly'|'biweekly'|'monthly'|'every_3_months'|'every_6_months'|'yearly'
     *             |\Enlivy\Enums\BillingSchedule\PhaseFrequency|null,
     *         execute_after?: string,
     *         max_occurrences?: int|null,
     *         organization_invoice_prefix_id?: string|null,
     *         due_date_type?: 'immediate'|'end_of_month'|'custom_days'|\Enlivy\Enums\Invoice\DueDateType|null,
     *         due_date_days?: int|null,
     *         order?: int,
     *         line_items?: array<array{
     *             name_lang_map?: array<string, mixed>,
     *             description_lang_map?: array<string, mixed>|null,
     *             unit_code?: string|null,
     *             organization_product_id?: string|null,
     *             type?: string|null,
     *             invoice_schema_map?: array{classification_identifier_cpv?: string|null}|null,
     *             quantity?: int|float|string,
     *             price?: int|float|string,
     *             discount?: int|float|string,
     *             organization_tax_class_id?: string|null,
     *             order?: int,
     *             pricing_currency?: string|null,
     *             pricing_currency_conversion_fee?: int|float|string|null,
     *             id?: string,
     *             _deleted?: bool,
     *         }>,
     *         id?: string,
     *         _deleted?: bool,
     *     }>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `phases.*.line_items.*.name_lang_map`: every line you send needs it or `organization_product_id`, one with its
     *   `id` too, and one you remove
     * Rows already stored:
     * - `payments`, `phases` and `phases.*.line_items`: a row with the `id` of a stored one changes it, one without
     *   `id` is added beside the stored ones, and one with `id` and `_deleted` is removed. What you leave out stays
     * In some cases:
     * - `payments.*.organization_payment_entity_type` is required with `organization_payment_entity_id`
     * - `phases.*.execute_after` is required without `id`
     * - `phases.*.due_date_days` is required when `due_date_type` is `custom_days`
     * - `phases.*.line_items.*.name_lang_map` is required without `organization_product_id`
     * - `status` is `cancelled`, or the value it has, while the schedule is `awaiting_payment`; never
     *   `awaiting_payment` for another schedule; only the value it has while a payment provider charges
     * - `renewal_policy` is `on_cycle_date` alone for an inbound schedule or one a saved payment method pays
     * - `proforma_days_before` is refused for an inbound schedule or one a saved payment method pays
     * - `organization_user_payment_method_id` is a payment method of `organization_receiver_user_id`
     * - `payments.*.status`, `payments.*.issued_at`, `payments.*.due_at` and `payments.*.paid_at` are refused with
     *   `organization_payment_entity_id`
     * - `phases` is refused when `management_type` is `stripe_hosted`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): BillingSchedule
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * @param array{
     *     organization_billing_package_id?: string|null,
     *     organization_billing_package_subscription_term_id?: string|null,
     *     selected_group_items?: array<SelectedGroupItemFields>|null,
     *     custom_line_items?: array<CustomLineItemFields>|null,
     *     proration_mode?: 'none'|'prorate_immediately'|'prorate_next_invoice'
     *         |\Enlivy\Enums\BillingPackage\ProrationPolicy|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `selected_group_items` and `custom_line_items`: what you send takes the place of every stored row, so send
     *   them all. Left out, the stored ones are removed
     * In some cases:
     * - `custom_line_items.*.name_lang_map` is required without `organization_product_id`
     */
    public function reconfigure(string $id, array $params, ?RequestOptions $opts = null): BillingSchedule
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/reconfigure"), $params, $opts);
    }

    // Returns the proration/charge preview (not a billing schedule); apply with reconfigure().
    /**
     * @param array{
     *     organization_billing_package_id?: string|null,
     *     organization_billing_package_subscription_term_id?: string|null,
     *     selected_group_items?: array<SelectedGroupItemFields>|null,
     *     custom_line_items?: array<CustomLineItemFields>|null,
     *     proration_mode?: 'none'|'prorate_immediately'|'prorate_next_invoice'
     *         |\Enlivy\Enums\BillingPackage\ProrationPolicy|null,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `custom_line_items.*.name_lang_map` is required without `organization_product_id`
     */
    public function previewReconfigure(string $id, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/preview-reconfigure"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Move a schedule a payment provider charges over to Enlivy, which charges
     * `organization_user_payment_method_id` from the next cycle on. Refused with `409`
     * `billing_schedule_migration_refused` while anything stands in the way.
     *
     * @param array{organization_user_payment_method_id: string, organization_id?: string|null} $params
     */
    public function migrate(string $id, array $params, ?RequestOptions $opts = null): BillingSchedule
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/migrate"), $params, $opts);
    }

    /**
     * Takes the parameters of `migrate()` and writes nothing. Answers `payment_provider`,
     * `next_payment_create_at`, `next_payment_total`, `last_payment_total`, `currency` and `blockers`,
     * values of `Enums\BillingSchedule\MigrationBlockers`; empty when the schedule can be migrated.
     *
     * @param array{organization_user_payment_method_id: string, organization_id?: string|null} $params
     */
    public function previewMigrate(string $id, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/preview-migrate"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function pause(string $id, array $params = [], ?RequestOptions $opts = null): BillingSchedule
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/pause"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function resume(string $id, array $params = [], ?RequestOptions $opts = null): BillingSchedule
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/resume"), $params, $opts);
    }

    /**
     * Cancels at the end of the paid period; the schedule keeps its status until `cancel_effective_at`. One still
     * `awaiting_payment` is cancelled at once.
     *
     * @param array{reason?: string|null, organization_id?: string|null} $params
     */
    public function cancel(string $id, array $params = [], ?RequestOptions $opts = null): BillingSchedule
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingSchedule */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/cancel"), $params, $opts);
    }
}
