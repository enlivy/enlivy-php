<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Proposal;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class ProposalService extends AbstractService
{
    use HasRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'proposals';
    protected const ?string RESOURCE_CLASS = Proposal::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'project',
        'billing_package',
        'billing_package_payment_plan',
        'subscription_term',
        'payments',
        'proposal_contracts',
        'billing_schedule',
        'invoice',
        'proforma_invoice',
        'prospect',
        'receiver_user',
        'sender_user',
        'created_by_user',
        'deleted_by_user',
        'expired_by_user',
        'stage_detail',
    ];

    public const array AVAILABLE_FILTERS = [
        'status',
        'currency',
        'organization_project_id',
        'organization_billing_package_id',
        'organization_prospect_id',
        'organization_receiver_user_id',
        'status_group',
        'sent_at_from',
        'sent_at_to',
        'sent_within_last_days',
        'accepted_at_from',
        'accepted_at_to',
        'accepted_within_last_days',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     status?: 'draft'|'lead_configured'|'sent'|'viewed'|'accepted'|'agreed'|'first_payment_pending'|'active'
     *         |'completed'|'rejected'|'expired'|\Enlivy\Enums\Proposal\Statuses,
     *     status_group?: 'open'|'won'|'lost'|\Enlivy\Enums\Proposal\StatusGroups|array<'open'|'won'|'lost'
     *         |\Enlivy\Enums\Proposal\StatusGroups>,
     *     currency?: string,
     *     sent_at_from?: string,
     *     sent_at_to?: string,
     *     sent_within_last_days?: int,
     *     accepted_at_from?: string,
     *     accepted_at_to?: string,
     *     accepted_within_last_days?: int,
     *     organization_billing_package_id?: string,
     *     organization_prospect_id?: string,
     *     organization_project_id?: string,
     *     organization_receiver_user_id?: string,
     *     q_in?: string|array<string>,
     *     q?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<Proposal>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Proposal> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Proposal
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Proposal */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     currency: string,
     *     expires_at: string,
     *     organization_project_id?: string|null,
     *     organization_billing_package_id?: string|null,
     *     organization_billing_package_payment_plan_id?: string|null,
     *     organization_prospect_id?: string|null,
     *     organization_receiver_user_id?: string|null,
     *     recipient_email?: string|null,
     *     recipient_name?: string|null,
     *     organization_sender_user_id?: string|null,
     *     billed_currency?: string|null,
     *     exchange_rate_guarantee?: 'invoice'|'acceptance'|\Enlivy\Enums\BillingPackage\ExchangeRateGuarantees|null,
     *     allowed_currencies?: array<string>|null,
     *     allowed_payment_methods?: array<'bank_transfer'|'card_payment'|'stripe_card_payment'|'paypal'|'cash'
     *         |'paid_by_personal_funds'|\Enlivy\Enums\PaymentMethod>|null,
     *     organization_bank_account_ids?: array<string>|null,
     *     currency_conversion_fee?: int|float|string|null,
     *     note_lang_map?: array<string, mixed>|null,
     *     payments?: array<array{
     *         name_lang_map?: array<string, mixed>|null,
     *         days_after_order?: int,
     *         order?: int,
     *         line_items?: array<array{
     *             organization_product_id?: string|null,
     *             name_lang_map?: array<string, mixed>,
     *             description_lang_map?: array<string, mixed>|null,
     *             unit_code?: string|null,
     *             type?: 'digital'|'physical'|'service'|'bonus'|'penalty'|\Enlivy\Enums\Product\Types|null,
     *             invoice_schema_map?: array{classification_identifier_cpv?: string|null}|null,
     *             quantity?: int|float|string,
     *             price?: int|float|string,
     *             discount?: int|float|string|null,
     *             organization_tax_class_id?: string|null,
     *             order?: int,
     *             is_optional?: bool,
     *         }>|null,
     *     }>|null,
     *     proposal_contracts?: array<array{
     *         organization_contract_id: string,
     *         is_required?: bool|null,
     *         order?: int|null,
     *     }>|null,
     *     outcome_mode?: 'sale'|'funding'|'agreement'|\Enlivy\Enums\BillingPackage\OutcomeMode|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `payments.*.line_items.*.name_lang_map` is required without `organization_product_id`
     * - `currency` and `billed_currency` are each one of `allowed_currencies`
     * - `organization_prospect_id` and `organization_receiver_user_id` are refused with `recipient_email`
     * - `recipient_email` is refused with `organization_prospect_id` or `organization_receiver_user_id`
     */
    public function create(array $params, ?RequestOptions $opts = null): Proposal
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Proposal */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     organization_project_id?: string|null,
     *     organization_billing_package_id?: string|null,
     *     organization_billing_package_payment_plan_id?: string|null,
     *     organization_billing_schedule_id?: string|null,
     *     organization_prospect_id?: string|null,
     *     organization_receiver_user_id?: string|null,
     *     recipient_email?: string|null,
     *     recipient_name?: string|null,
     *     organization_sender_user_id?: string|null,
     *     currency?: string,
     *     billed_currency?: string|null,
     *     exchange_rate_guarantee?: 'invoice'|'acceptance'|\Enlivy\Enums\BillingPackage\ExchangeRateGuarantees|null,
     *     allowed_currencies?: array<string>|null,
     *     allowed_payment_methods?: array<'bank_transfer'|'card_payment'|'stripe_card_payment'|'paypal'|'cash'
     *         |'paid_by_personal_funds'|\Enlivy\Enums\PaymentMethod>|null,
     *     organization_bank_account_ids?: array<string>|null,
     *     currency_conversion_fee?: int|float|string|null,
     *     expires_at?: string,
     *     note_lang_map?: array<string, mixed>|null,
     *     payments?: array<array{
     *         id?: string,
     *         name_lang_map?: array<string, mixed>|null,
     *         days_after_order?: int,
     *         order?: int,
     *         _deleted?: bool,
     *         line_items?: array<array{
     *             id?: string,
     *             organization_product_id?: string|null,
     *             name_lang_map?: array<string, mixed>,
     *             description_lang_map?: array<string, mixed>|null,
     *             unit_code?: string|null,
     *             type?: 'digital'|'physical'|'service'|'bonus'|'penalty'|\Enlivy\Enums\Product\Types|null,
     *             invoice_schema_map?: array{classification_identifier_cpv?: string|null}|null,
     *             quantity?: int|float|string,
     *             price?: int|float|string,
     *             discount?: int|float|string|null,
     *             organization_tax_class_id?: string|null,
     *             order?: int,
     *             is_optional?: bool,
     *             _deleted?: bool,
     *         }>|null,
     *     }>|null,
     *     proposal_contracts?: array<array{
     *         id?: string|null,
     *         organization_contract_id?: string,
     *         is_required?: bool|null,
     *         order?: int|null,
     *         _deleted?: bool|null,
     *     }>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `payments`, `payments.*.line_items` and `proposal_contracts`: a row with the `id` of a stored one changes it,
     *   one without `id` is added beside the stored ones, and one with `id` and `_deleted` is removed. What you leave
     *   out stays
     * In some cases:
     * - `proposal_contracts.*.organization_contract_id` is required without `id`
     * - `organization_prospect_id` and `organization_receiver_user_id` are refused with `recipient_email`
     * - `recipient_email` is refused with `organization_prospect_id` or `organization_receiver_user_id`
     * - `currency` and `billed_currency` are each one of `allowed_currencies`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): Proposal
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Proposal */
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
     *     organization_billing_package_id: string,
     *     organization_billing_package_payment_plan_id?: string|null,
     *     organization_billing_package_subscription_term_id?: string|null,
     *     selected_group_items?: array<array{id: string, quantity?: int|null}>|null,
     *     line_quantities?: array<array{id: string, quantity: int}>|null,
     *     organization_prospect_id?: string|null,
     *     organization_receiver_user_id?: string|null,
     *     recipient_email?: string|null,
     *     recipient_name?: string|null,
     *     organization_sender_user_id?: string|null,
     *     billed_currency?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `organization_billing_package_payment_plan_id` is required for a `one_time` package, and refused for a
     *   subscription package
     * - `organization_prospect_id` and `organization_receiver_user_id` are refused with `recipient_email`
     * - `recipient_email` is refused with `organization_prospect_id` or `organization_receiver_user_id`
     */
    public function fromBillingPackage(array $params, ?RequestOptions $opts = null): Proposal
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Proposal */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/from-billing-package'), $params, $opts);
    }

    /**
     * @param array{
     *     send_to?: string|null,
     *     message?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function send(string $id, array $params = [], ?RequestOptions $opts = null): Proposal
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Proposal */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/send"), $params, $opts);
    }

    /**
     * @param array{
     *     payment_method_kind?: 'bank_transfer'|'card'|\Enlivy\Enums\Proposal\PaymentMethodKind|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `payment_method_kind` is required when the proposal leaves the payment method open
     */
    public function accept(string $id, array $params = [], ?RequestOptions $opts = null): Proposal
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Proposal */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/accept"), $params, $opts);
    }

    /**
     * Manually create a billing schedule from an accepted subscription proposal.
     *
     * @param array{
     *     start_at?: string|null,
     *     max_occurrences?: int|null,
     *     payment_method?: 'bank_transfer'|'card'|\Enlivy\Enums\Proposal\PaymentMethodKind|null,
     *     organization_user_payment_method_id?: string|null,
     *     organization_bank_account_id?: string|null,
     *     name_lang_map?: array<string, mixed>|null,
     *     currency?: string|null,
     *     currency_conversion_fee?: int|float|string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function createBillingSchedule(string $id, array $params = [], ?RequestOptions $opts = null): Proposal
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Proposal */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/billing-schedule"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function reject(string $id, array $params = [], ?RequestOptions $opts = null): Proposal
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Proposal */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/reject"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function expire(string $id, array $params = [], ?RequestOptions $opts = null): Proposal
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Proposal */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/expire"), $params, $opts);
    }

    /**
     * @param array{
     *     message: string,
     *     send_to?: string|null,
     *     organization_id?: string|null,
     * } $params
     */
    public function email(string $id, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/email"), $params, $opts, EnlivyObject::class);
    }

    /**
     * @param array{
     *     organization_contract_id: string,
     *     is_required?: bool|null,
     *     order?: int|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function attachContract(string $id, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/contracts"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function detachContract(string $id, string $contractId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/contracts/{$this->segment($contractId)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function reopen(string $id, array $params = [], ?RequestOptions $opts = null): Proposal
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Proposal */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/reopen"), $params, $opts);
    }
}
