<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\BillingPackage;

use Enlivy\Collection;
use Enlivy\DownloadedFile;
use Enlivy\EnlivyObject;
use Enlivy\Organization\BillingPackage;
use Enlivy\Organization\Contract;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type PriceFields array{
 *     currency: string,
 *     price: int|float|string,
 *     discount?: int|float|string|null,
 * }
 * @phpstan-type DisplayConditionFields array{
 *     payment_plan_ids?: array{include?: array<string>|null, exclude?: array<string>|null}|null,
 *     group_item_ids?: array{include?: array<string>|null, exclude?: array<string>|null}|null,
 *     receiver_type?: array{include?: array<string>|null, exclude?: array<string>|null}|null,
 * }
 * @phpstan-type IdentityDocumentFields array{
 *     id?: string|null,
 *     kind?: 'national_identifier'|'identity_card'|'passport'|\Enlivy\Enums\User\IdentityDocumentKinds|null,
 *     country_code?: string|null,
 *     information?: array<string, mixed>|null,
 *     issued_on?: string|null,
 *     expiration_date?: string|null,
 * }
 */
class BillingPackageService extends AbstractService
{
    use HasRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'billing-packages';
    protected const ?string RESOURCE_CLASS = BillingPackage::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'project',
        'groups',
        'payment_plans',
        'contract_templates',
        'subscription_terms',
        'created_by_user',
        'deleted_by_user',
        'expired_by_user',
    ];

    public const array AVAILABLE_FILTERS = [
        'is_active',
        'type',
        'organization_project_id',
        'only_available',
        'name',
        'description',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     name?: string,
     *     description?: string,
     *     organization_project_id?: string,
     *     type?: 'subscription'|'one_time'|\Enlivy\Enums\BillingPackage\PackageType,
     *     is_active?: bool,
     *     only_available?: bool,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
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
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): BillingPackage
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingPackage */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     alias: string,
     *     name_lang_map: array<string, mixed>,
     *     locale: string,
     *     locale_list: array<string>,
     *     type: 'subscription'|'one_time'|\Enlivy\Enums\BillingPackage\PackageType,
     *     currency: string,
     *     currency_list: array<string>,
     *     organization_project_id?: string|null,
     *     description_lang_map?: array<string, mixed>|null,
     *     is_active?: bool,
     *     customer_can_reconfigure?: bool,
     *     customer_can_cancel?: bool,
     *     customer_can_pause?: bool,
     *     portal_discovery_mode?: 'disabled'|'request'|'checkout'|\Enlivy\Enums\BillingPackage\PortalDiscoveryMode|null,
     *     outcome_mode?: 'sale'|'funding'|'agreement'|\Enlivy\Enums\BillingPackage\OutcomeMode|null,
     *     expires_at?: string|null,
     *     proposal_valid_for_seconds?: int|null,
     *     allowed_payment_methods?: array<'bank_transfer'|'card_payment'|'stripe_card_payment'|'paypal'|'cash'
     *         |'paid_by_personal_funds'|\Enlivy\Enums\PaymentMethod>|null,
     *     organization_bank_account_ids?: array<string>|null,
     *     currency_conversion_fee?: int|float|string|null,
     *     exchange_rate_guarantee?: 'invoice'|'acceptance'|\Enlivy\Enums\BillingPackage\ExchangeRateGuarantees|null,
     *     subscription_terms?: array<array{
     *         name_lang_map?: array<string, mixed>|null,
     *         description_lang_map?: array<string, mixed>|null,
     *         primary_currency: string,
     *         frequency: 'weekly'|'biweekly'|'monthly'|'every_3_months'|'every_6_months'|'yearly'
     *             |\Enlivy\Enums\BillingSchedule\PhaseFrequency,
     *         due_date_type?: 'immediate'|'end_of_month'|'custom_days'|\Enlivy\Enums\Invoice\DueDateType|null,
     *         due_date_days?: int|null,
     *         trial_days?: int|null,
     *         contract_min_months?: int|null,
     *         cancellation_notice_days?: int|null,
     *         proration_policy?: 'none'|'prorate_immediately'|'prorate_next_invoice'
     *             |\Enlivy\Enums\BillingPackage\ProrationPolicy|null,
     *         status?: 'active'|'archived'|\Enlivy\Enums\BillingPackage\SubscriptionTermStatuses,
     *         is_default?: bool,
     *         order?: int,
     *         items?: array<array{
     *             organization_billing_package_group_item_id: string,
     *             is_available?: bool,
     *             unit_code?: string|null,
     *             invoice_schema_map?: array<string, mixed>|null,
     *             prices?: array<PriceFields>|null,
     *         }>|null,
     *     }>,
     *     groups?: array<array{
     *         name_lang_map: array<string, mixed>,
     *         description_lang_map?: array<string, mixed>|null,
     *         selection_mode: 'fixed'|'select_one'|'select_many'|\Enlivy\Enums\BillingPackage\SelectionMode,
     *         is_required?: bool,
     *         allow_quantity?: bool,
     *         order?: int,
     *         items: array<array{
     *             organization_product_id: string,
     *             is_default?: bool,
     *             min_quantity?: int,
     *             max_quantity?: int|null,
     *             default_quantity?: int,
     *             quantity_price_tiers?: array<string, mixed>|null,
     *             order?: int,
     *         }>,
     *     }>,
     *     payment_plans?: array<array{
     *         name_lang_map: array<string, mixed>,
     *         description_lang_map?: array<string, mixed>|null,
     *         currency: string,
     *         frequency?: 'weekly'|'biweekly'|'monthly'|'every_3_months'|'every_6_months'|'yearly'
     *             |\Enlivy\Enums\BillingSchedule\PhaseFrequency|null,
     *         due_date_type?: 'immediate'|'end_of_month'|'custom_days'|\Enlivy\Enums\Invoice\DueDateType|null,
     *         due_date_days?: int|null,
     *         is_active?: bool,
     *         order?: int,
     *         phases?: array<array{
     *             organization_invoice_prefix_id?: string|null,
     *             name_lang_map?: array<string, mixed>|null,
     *             description_lang_map?: array<string, mixed>|null,
     *             days_after_anchor?: int,
     *             frequency?: 'weekly'|'biweekly'|'monthly'|'every_3_months'|'every_6_months'|'yearly'
     *                 |\Enlivy\Enums\BillingSchedule\PhaseFrequency|null,
     *             max_occurrences?: int|null,
     *             due_date_type?: 'immediate'|'end_of_month'|'custom_days'|\Enlivy\Enums\Invoice\DueDateType|null,
     *             due_date_days?: int|null,
     *             order?: int,
     *             line_items?: array<array{
     *                 organization_product_id?: string|null,
     *                 organization_tax_class_id?: string|null,
     *                 name_lang_map?: array<string, mixed>,
     *                 description_lang_map?: array<string, mixed>|null,
     *                 unit_code?: string|null,
     *                 type?: string|null,
     *                 invoice_schema_map?: array<string, mixed>|null,
     *                 quantity?: int|float|string,
     *                 price?: int|float|string,
     *                 discount?: int|float|string|null,
     *                 allow_quantity?: bool,
     *                 min_quantity?: int,
     *                 max_quantity?: int|null,
     *                 quantity_price_tiers?: array<string, mixed>|null,
     *                 is_optional?: bool,
     *                 order?: int,
     *             }>|null,
     *         }>|null,
     *     }>,
     *     contract_templates?: array<array{
     *         organization_contract_prefix_id?: string|null,
     *         title_lang_map: array<string, mixed>,
     *         introduction_lang_map?: array<string, mixed>|null,
     *         sender_rawd_lang_map?: array<string, mixed>|null,
     *         receiver_rawd_lang_map?: array<string, mixed>|null,
     *         contract_trigger?: 'on_acceptance'|'on_first_payment'|'on_full_payment'
     *             |\Enlivy\Enums\BillingPackage\ContractTrigger|null,
     *         contract_default_sender_user_id?: string|null,
     *         order?: int,
     *         sections?: array<array{
     *             content_source?: 'standard'|'reusable_content'|'purchase_items'|'purchase_terms'|'purchase_summary'
     *                 |'product_list'|'purchased_product_list'|\Enlivy\Enums\BillingPackage\ContractSectionContentSources|null,
     *             organization_reusable_content_id?: string|null,
     *             title_lang_map?: array<string, mixed>|null,
     *             content_lang_map?: array<string, mixed>|null,
     *             order?: int,
     *             display_conditions?: DisplayConditionFields|null,
     *             configuration?: array{mode?: 'allow'|'exclude'|null, product_ids?: array<string>|null}|null,
     *         }>|null,
     *         party_selection?: 'standard'|'custom'|\Enlivy\Enums\BillingPackage\ContractPartySelections|null,
     *         parties?: array<array{
     *             source: 'sender'|'receiver'|'assigned'|'stated'|\Enlivy\Enums\BillingPackage\ContractPartySources,
     *             organization_user_id?: string,
     *             referenced_as_lang_map: array<string, mixed>,
     *             role_lang_map?: array<string, mixed>|null,
     *             identity_requirement?: 'contact'|'identity_document'|'civil_registry'
     *                 |\Enlivy\Enums\Contract\PartyIdentityRequirements|null,
     *             is_signature_required?: bool,
     *             appears_as_party?: bool,
     *             order?: int,
     *             party_type?: 'individual'|'organization'|\Enlivy\Enums\PartyTypes|null,
     *             party_country_code?: string|null,
     *             first_name?: string|null,
     *             last_name?: string|null,
     *             party_citizenship?: string|null,
     *             birthdate?: string|null,
     *             birthplace?: string|null,
     *             identity_documents?: array<IdentityDocumentFields>|null,
     *             organization_name?: string|null,
     *             organization_type?: string|null,
     *             contact_email_address?: string|null,
     *             contact_phone_number?: string|null,
     *             contact_phone_number_country_code?: string|null,
     *             address_line_1?: string|null,
     *             address_line_2?: string|null,
     *             address_city?: string|null,
     *             address_zip_code?: string|null,
     *             address_country_code?: string|null,
     *             address_iso_3166?: string|null,
     *             information?: array<string, mixed>|null,
     *             organization_information?: array<string, mixed>|null,
     *         }>|null,
     *     }>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `subscription_terms` and `groups` are required when `type` is `subscription`, and refused otherwise
     * - `payment_plans.*.phases.*.line_items.*.name_lang_map` is required without `organization_product_id`
     * - `contract_templates.*.sections.*.organization_reusable_content_id` is required when `content_source` is
     *   `reusable_content`, and refused otherwise
     * - `contract_templates.*.sections.*.content_lang_map` is required when `content_source` is `standard`, and
     *   refused when `content_source` is `reusable_content`
     * - `contract_templates.*.parties.*.organization_user_id` is required when `source` is `assigned`, and refused
     *   otherwise
     * - `contract_templates.*.parties.*.identity_documents.*.id` is required without `kind`
     * - `contract_templates.*.parties.*.identity_documents.*.country_code` and
     *   `contract_templates.*.parties.*.identity_documents.*.information` are required with `kind`
     * - `currency` is one of `currency_list`
     * - `portal_discovery_mode` is `checkout` for the `outcome_mode` sale alone
     * - `groups.*.items.*.quantity_price_tiers` is refused unless `groups.*.allow_quantity` is `true`, and stated as a
     *   percent of the baseline price alone
     * - `payment_plans` is refused unless `type` is `one_time`
     * - `payment_plans.*.phases.*.line_items.*.quantity_price_tiers` is refused unless `allow_quantity` is `true`
     * - `contract_templates.*.contract_trigger` is `on_acceptance` alone for an `outcome_mode` other than sale
     * - `contract_templates.*.parties.*.identity_documents` is refused for a party that is a company
     * - `contract_templates.*.parties.*.identity_documents.*.issued_on` and
     *   `contract_templates.*.parties.*.identity_documents.*.expiration_date` are refused when `kind` is
     *   `national_identifier`
     * - `contract_templates.*.parties.*.address_iso_3166` is a subdivision of `address_country_code`, or of
     *   `party_country_code`
     * - `contract_templates.*.parties.*.information` is refused for a party that is a person
     * - `contract_templates.*.parties.*.organization_information` is refused when it states nothing the country asks
     *   for
     */
    public function create(array $params, ?RequestOptions $opts = null): BillingPackage
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingPackage */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     organization_project_id?: string|null,
     *     alias?: string,
     *     name_lang_map?: array<string, mixed>,
     *     description_lang_map?: array<string, mixed>|null,
     *     type?: string,
     *     locale?: string,
     *     locale_list?: array<string>,
     *     currency?: string,
     *     currency_list?: array<string>,
     *     is_active?: bool,
     *     customer_can_reconfigure?: bool,
     *     customer_can_cancel?: bool,
     *     customer_can_pause?: bool,
     *     portal_discovery_mode?: 'disabled'|'request'|'checkout'|\Enlivy\Enums\BillingPackage\PortalDiscoveryMode|null,
     *     outcome_mode?: 'sale'|'funding'|'agreement'|\Enlivy\Enums\BillingPackage\OutcomeMode|null,
     *     expires_at?: string|null,
     *     proposal_valid_for_seconds?: int|null,
     *     allowed_payment_methods?: array<'bank_transfer'|'card_payment'|'stripe_card_payment'|'paypal'|'cash'
     *         |'paid_by_personal_funds'|\Enlivy\Enums\PaymentMethod>|null,
     *     organization_bank_account_ids?: array<string>|null,
     *     currency_conversion_fee?: int|float|string|null,
     *     exchange_rate_guarantee?: 'invoice'|'acceptance'|\Enlivy\Enums\BillingPackage\ExchangeRateGuarantees|null,
     *     subscription_terms?: array<array{
     *         id?: string|null,
     *         _deleted?: bool,
     *         name_lang_map?: array<string, mixed>|null,
     *         description_lang_map?: array<string, mixed>|null,
     *         primary_currency?: string,
     *         frequency?: 'weekly'|'biweekly'|'monthly'|'every_3_months'|'every_6_months'|'yearly'
     *             |\Enlivy\Enums\BillingSchedule\PhaseFrequency,
     *         due_date_type?: 'immediate'|'end_of_month'|'custom_days'|\Enlivy\Enums\Invoice\DueDateType|null,
     *         due_date_days?: int|null,
     *         trial_days?: int|null,
     *         contract_min_months?: int|null,
     *         cancellation_notice_days?: int|null,
     *         proration_policy?: 'none'|'prorate_immediately'|'prorate_next_invoice'
     *             |\Enlivy\Enums\BillingPackage\ProrationPolicy|null,
     *         status?: 'active'|'archived'|\Enlivy\Enums\BillingPackage\SubscriptionTermStatuses,
     *         is_default?: bool,
     *         order?: int,
     *         items?: array<array{
     *             id?: string|null,
     *             _deleted?: bool,
     *             organization_billing_package_group_item_id?: string,
     *             is_available?: bool,
     *             unit_code?: string|null,
     *             invoice_schema_map?: array<string, mixed>|null,
     *             prices?: array<PriceFields>|null,
     *         }>|null,
     *     }>,
     *     groups?: array<array{
     *         id?: string,
     *         name_lang_map?: array<string, mixed>,
     *         description_lang_map?: array<string, mixed>|null,
     *         selection_mode?: 'fixed'|'select_one'|'select_many'|\Enlivy\Enums\BillingPackage\SelectionMode,
     *         is_required?: bool,
     *         allow_quantity?: bool,
     *         order?: int,
     *         _deleted?: bool,
     *         items?: array<array{
     *             id?: string,
     *             organization_product_id?: string,
     *             is_default?: bool,
     *             min_quantity?: int,
     *             max_quantity?: int|null,
     *             default_quantity?: int,
     *             quantity_price_tiers?: array<string, mixed>|null,
     *             order?: int,
     *             _deleted?: bool,
     *         }>|null,
     *     }>,
     *     payment_plans?: array<array{
     *         id?: string,
     *         name_lang_map?: array<string, mixed>,
     *         description_lang_map?: array<string, mixed>|null,
     *         currency?: string,
     *         frequency?: 'weekly'|'biweekly'|'monthly'|'every_3_months'|'every_6_months'|'yearly'
     *             |\Enlivy\Enums\BillingSchedule\PhaseFrequency|null,
     *         due_date_type?: 'immediate'|'end_of_month'|'custom_days'|\Enlivy\Enums\Invoice\DueDateType|null,
     *         due_date_days?: int|null,
     *         is_active?: bool,
     *         order?: int,
     *         _deleted?: bool,
     *         phases?: array<array{
     *             id?: string,
     *             organization_invoice_prefix_id?: string|null,
     *             name_lang_map?: array<string, mixed>|null,
     *             description_lang_map?: array<string, mixed>|null,
     *             days_after_anchor?: int,
     *             frequency?: 'weekly'|'biweekly'|'monthly'|'every_3_months'|'every_6_months'|'yearly'
     *                 |\Enlivy\Enums\BillingSchedule\PhaseFrequency|null,
     *             max_occurrences?: int|null,
     *             due_date_type?: 'immediate'|'end_of_month'|'custom_days'|\Enlivy\Enums\Invoice\DueDateType|null,
     *             due_date_days?: int|null,
     *             order?: int,
     *             _deleted?: bool,
     *             line_items?: array<array{
     *                 id?: string,
     *                 organization_product_id?: string|null,
     *                 organization_tax_class_id?: string|null,
     *                 name_lang_map?: array<string, mixed>,
     *                 description_lang_map?: array<string, mixed>|null,
     *                 unit_code?: string|null,
     *                 type?: string|null,
     *                 invoice_schema_map?: array<string, mixed>|null,
     *                 quantity?: int|float|string,
     *                 price?: int|float|string,
     *                 discount?: int|float|string|null,
     *                 allow_quantity?: bool,
     *                 min_quantity?: int,
     *                 max_quantity?: int|null,
     *                 quantity_price_tiers?: array<string, mixed>|null,
     *                 is_optional?: bool,
     *                 order?: int,
     *                 _deleted?: bool,
     *             }>|null,
     *         }>|null,
     *     }>,
     *     contract_templates?: array<array{
     *         id?: string,
     *         organization_contract_prefix_id?: string|null,
     *         title_lang_map?: array<string, mixed>,
     *         introduction_lang_map?: array<string, mixed>|null,
     *         sender_rawd_lang_map?: array<string, mixed>|null,
     *         receiver_rawd_lang_map?: array<string, mixed>|null,
     *         contract_trigger?: 'on_acceptance'|'on_first_payment'|'on_full_payment'
     *             |\Enlivy\Enums\BillingPackage\ContractTrigger|null,
     *         contract_default_sender_user_id?: string|null,
     *         order?: int,
     *         _deleted?: bool,
     *         sections?: array<array{
     *             id?: string,
     *             content_source?: 'standard'|'reusable_content'|'purchase_items'|'purchase_terms'|'purchase_summary'
     *                 |'product_list'|'purchased_product_list'|\Enlivy\Enums\BillingPackage\ContractSectionContentSources|null,
     *             organization_reusable_content_id?: string|null,
     *             title_lang_map?: array<string, mixed>|null,
     *             content_lang_map?: array<string, mixed>|null,
     *             order?: int,
     *             display_conditions?: DisplayConditionFields|null,
     *             configuration?: array{mode?: 'allow'|'exclude'|null, product_ids?: array<string>|null}|null,
     *             _deleted?: bool,
     *         }>|null,
     *         party_selection?: 'standard'|'custom'|\Enlivy\Enums\BillingPackage\ContractPartySelections|null,
     *         parties?: array<array{
     *             id?: string|null,
     *             _deleted?: bool,
     *             source: 'sender'|'receiver'|'assigned'|'stated'|\Enlivy\Enums\BillingPackage\ContractPartySources,
     *             organization_user_id?: string,
     *             referenced_as_lang_map: array<string, mixed>,
     *             role_lang_map?: array<string, mixed>|null,
     *             identity_requirement?: 'contact'|'identity_document'|'civil_registry'
     *                 |\Enlivy\Enums\Contract\PartyIdentityRequirements|null,
     *             is_signature_required?: bool,
     *             appears_as_party?: bool,
     *             order?: int,
     *             party_type?: 'individual'|'organization'|\Enlivy\Enums\PartyTypes|null,
     *             party_country_code?: string|null,
     *             first_name?: string|null,
     *             last_name?: string|null,
     *             party_citizenship?: string|null,
     *             birthdate?: string|null,
     *             birthplace?: string|null,
     *             identity_documents?: array<IdentityDocumentFields>|null,
     *             organization_name?: string|null,
     *             organization_type?: string|null,
     *             contact_email_address?: string|null,
     *             contact_phone_number?: string|null,
     *             contact_phone_number_country_code?: string|null,
     *             address_line_1?: string|null,
     *             address_line_2?: string|null,
     *             address_city?: string|null,
     *             address_zip_code?: string|null,
     *             address_country_code?: string|null,
     *             address_iso_3166?: string|null,
     *             information?: array<string, mixed>|null,
     *             organization_information?: array<string, mixed>|null,
     *         }>|null,
     *     }>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `subscription_terms` and `subscription_terms.*.items`: a row with the `id` of a stored one changes it, and one
     *   without `id` is added. What you leave out is removed
     * - `subscription_terms.*.items.*.prices` and `contract_templates.*.parties.*.identity_documents`: what you send
     *   takes the place of every stored row, so send them all
     * - `groups`, `groups.*.items`, `payment_plans`, `payment_plans.*.phases`, `payment_plans.*.phases.*.line_items`,
     *   `contract_templates`, `contract_templates.*.sections` and `contract_templates.*.parties`: a row with the `id`
     *   of a stored one changes it, one without `id` is added beside the stored ones, and one with `id` and `_deleted`
     *   is removed. What you leave out stays
     * In some cases:
     * - `currency` is required with `currency_list`, and one of `currency_list`
     * - `currency_list` is required with `currency`
     * - `subscription_terms.*.primary_currency`, `subscription_terms.*.frequency`,
     *   `subscription_terms.*.items.*.organization_billing_package_group_item_id`, `groups.*.name_lang_map`,
     *   `groups.*.selection_mode`, `groups.*.items.*.organization_product_id`, `payment_plans.*.name_lang_map` and
     *   `payment_plans.*.currency` are required without `id`
     * - `payment_plans.*.phases.*.line_items.*.name_lang_map` is required without `organization_product_id` and `id`
     * - `contract_templates.*.sections.*.organization_reusable_content_id` is required when `content_source` is
     *   `reusable_content`, and refused otherwise
     * - `contract_templates.*.sections.*.content_lang_map` is required when `content_source` is `standard`, and
     *   refused when `content_source` is `reusable_content`
     * - `contract_templates.*.parties.*.organization_user_id` is required when `source` is `assigned`, and refused
     *   otherwise
     * - `contract_templates.*.parties.*.identity_documents.*.id` is required without `kind`
     * - `contract_templates.*.parties.*.identity_documents.*.country_code` and
     *   `contract_templates.*.parties.*.identity_documents.*.information` are required with `kind`
     * - `locale` and `locale_list` are sent together
     * - `portal_discovery_mode` is `checkout` for the `outcome_mode` sale alone
     * - `subscription_terms` and `groups` are refused unless `type` is `subscription`
     * - `groups.*.items.*.quantity_price_tiers` is refused unless `groups.*.allow_quantity` is `true`, and stated as a
     *   percent of the baseline price alone
     * - `payment_plans` is refused unless `type` is `one_time`
     * - `payment_plans.*.phases.*.line_items.*.quantity_price_tiers` is refused unless `allow_quantity` is `true`
     * - `contract_templates.*.contract_trigger` is `on_acceptance` alone for an `outcome_mode` other than sale
     * - `contract_templates.*.parties.*.identity_documents` is refused for a party that is a company
     * - `contract_templates.*.parties.*.identity_documents.*.issued_on` and
     *   `contract_templates.*.parties.*.identity_documents.*.expiration_date` are refused when `kind` is
     *   `national_identifier`
     * - `contract_templates.*.parties.*.address_iso_3166` is a subdivision of `address_country_code`, or of
     *   `party_country_code`
     * - `contract_templates.*.parties.*.information` is refused for a party that is a person
     * - `contract_templates.*.parties.*.organization_information` is refused when it states nothing the country asks
     *   for
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): BillingPackage
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingPackage */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function expire(string $id, array $params = [], ?RequestOptions $opts = null): BillingPackage
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var BillingPackage */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/expire"), $params, $opts);
    }

    /**
     * Accepts optional `layout` and `locale` query params.
     *
     * @param array{
     *     layout?: string,
     *     locale?: string,
     *     organization_id?: string|null,
     * } $params
     */
    public function download(string $id, array $params = [], ?RequestOptions $opts = null): DownloadedFile
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestRaw('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/download"), $params, $opts);
    }

    /**
     * Render a preview of one of the package's contract templates. Accepts an
     * optional `locale` (must be one of the package's locales).
     *
     * @param array{locale?: string, organization_id?: string|null} $params
     */
    public function previewContractTemplate(string $id, string $templateId, array $params = [], ?RequestOptions $opts = null): Contract
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Contract */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/contract-templates/{$this->segment($templateId)}/preview"), $params, $opts, Contract::class);
    }
}
