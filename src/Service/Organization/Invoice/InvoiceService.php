<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Invoice;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Invoice;
use Enlivy\Organization\InvoiceNetworkExchange;
use Enlivy\Organization\Receipt;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasDownload;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasTagging;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type TaxFields array{
 *     name: string,
 *     display_name: string,
 *     rate?: int|float|string,
 *     is_eu_vat_registered?: bool,
 *     has_eu_vat_properties: bool,
 *     eu_vat_class?: 'AE'|'E'|'S'|'Z'|'G'|'O'|'K'|'L'|'M'|'B'|\Enlivy\Enums\Tax\EuVatClasses,
 *     is_business_entity?: bool,
 *     is_compound?: bool,
 *     is_inclusive?: bool,
 * }
 * @phpstan-type OrganizationUserFields array{
 *     country_code: string,
 *     organization_user_role_id?: string,
 *     name?: string,
 *     first_name?: string,
 *     last_name?: string,
 *     email?: string|null,
 *     phone_number?: string,
 *     phone_number_country_code?: string|null,
 *     address_line_1?: string,
 *     address_line_2?: string|null,
 *     address_city?: string,
 *     address_county?: string,
 *     address_state?: string,
 *     address_zip_code?: string|null,
 *     address_iso_3166?: string|null,
 *     national_identifier?: string|null,
 *     organization_type?: string|null,
 *     organization_information?: array<string, mixed>,
 *     locale?: string,
 *     timezone?: string,
 *     birthdate?: string|null,
 *     birthplace?: string|null,
 *     citizenship?: string|null,
 *     payment_stripe_customer_id?: string|null,
 *     payment_stripe_customer_ids?: array<string>|null,
 * }
 * @phpstan-type OrganizationReceiverUserAddressFields array{
 *     country_code: string,
 *     name?: string|null,
 *     address_line_1: string,
 *     address_line_2?: string|null,
 *     address_city: string,
 *     address_county?: string|null,
 *     address_state?: string|null,
 *     address_zip_code?: string|null,
 *     address_iso_3166: string,
 * }
 * @phpstan-type OrganizationBankAccountFields array{
 *     name: string,
 *     currency: string,
 *     bank_name: string,
 *     bank_address: string,
 *     bank_country_code: string,
 *     account_information: array<string, mixed>,
 *     type?: 'standard'|'paypal'|'stripe'|\Enlivy\Enums\BankAccount\Types,
 *     balance?: int|float|string,
 *     payment_qr_types?: array<'iso_20022'|'ropay'|'sepa'|\Enlivy\Enums\BankAccount\PaymentQRTypes>|null,
 * }
 * @phpstan-type DownloadFields array{
 *     locale?: string,
 *     type?: 'pdf'|'at_gov_xml'|'at_nat_xml'|'es_xml'|'nl_xml'|'it_xml'|'ro_xml'|'peppol'|'cii'|'de_xml'
 *         |'de_cii_xml'|'facturx'|\Enlivy\Enums\Invoice\DownloadTypes,
 *     organization_id?: string|null,
 * }
 */
class InvoiceService extends AbstractService
{
    use HasRestore;
    use HasTagging;
    /** @use HasDownload<DownloadFields> */
    use HasDownload;
    use HasEventTrails;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'invoices';
    protected const ?string RESOURCE_CLASS = Invoice::class;

    public const array AVAILABLE_INCLUDES = [
        'bank_account',
        'invoice_prefix',
        'sender_user',
        'receiver_user',
        'receiver_user_address',
        'line_items',
        'receipts',
        'deleted_by_user',
        'party_locales',
        'tag_ids',
        'taxes',
        'network_exchange',
        'contract',
        'charge_logs',
        'latest_charge_log',
        'reversal_invoices',
        'parent_invoice',
        'organization_tasks',
        'settlement',
        'organization_currency_value',
        'billing_schedule',
        'proposal',
        'tax_threshold',
        'books',
        'tax_treatment',
    ];

    public const array LIST_INCLUDES = [
        'bank_account',
        'invoice_prefix',
        'sender_user',
        'receiver_user',
        'receiver_user_address',
        'line_items',
        'receipts',
        'deleted_by_user',
        'party_locales',
        'tag_ids',
        'taxes',
        'network_exchange',
        'contract',
        'charge_logs',
        'latest_charge_log',
        'reversal_invoices',
        'parent_invoice',
        'organization_tasks',
    ];

    public const array AVAILABLE_FILTERS = [
        'direction',
        'status',
        'type',
        'is_downloadable',
        'is_tax_charged',
        'bank_account_id',
        'currency',
        'organization_receiver_user_id',
        'organization_sender_user_id',
        'organization_user_id',
        'source',
        'total',
        'product_ids',
        'network_exchange',
        'peppol_exchange_push_option',
        'peppol_exchange_pushed',
        'is_api_charge',
        'api_charged_organization_id',
        'paid_at_from',
        'paid_at_to',
        'issued_at_from',
        'issued_at_to',
        'due_at_from',
        'due_at_to',
        'created_at_from',
        'created_at_to',
        'updated_at_from',
        'updated_at_to',
        'status_group',
        'issued_within_last_days',
        'paid_within_last_days',
        'tax_total_source',
        'total_from',
        'total_to',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     tag_ids?: string|array<string>,
     *     paid_at_from?: string,
     *     paid_at_to?: string,
     *     paid_within_last_days?: int,
     *     issued_at_from?: string,
     *     issued_at_to?: string,
     *     issued_within_last_days?: int,
     *     due_at_from?: string,
     *     due_at_to?: string,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     organization_sender_user_id?: string,
     *     organization_receiver_user_id?: string,
     *     is_downloadable?: bool,
     *     is_tax_charged?: bool,
     *     created_at_from?: string,
     *     created_at_to?: string,
     *     updated_at_from?: string,
     *     updated_at_to?: string,
     *     status?: 'approval_required'|'draft'|'scheduled'|'pending'|'sent_email'|'sent_physical'|'payment_partial'
     *         |'paid'|'solved'|'overdue'|'cancelled'|\Enlivy\Enums\Invoice\Statuses|array<'approval_required'|'draft'
     *         |'scheduled'|'pending'|'sent_email'|'sent_physical'|'payment_partial'|'paid'|'solved'|'overdue'
     *         |'cancelled'|\Enlivy\Enums\Invoice\Statuses>,
     *     status_group?: 'issued'|'unpaid'|'settled'|\Enlivy\Enums\Invoice\StatusGroups|array<'issued'|'unpaid'
     *         |'settled'|\Enlivy\Enums\Invoice\StatusGroups>,
     *     type?: 'standard'|'reversal'|'proforma'|'advance'|\Enlivy\Enums\Invoice\Types|array<'standard'|'reversal'
     *         |'proforma'|'advance'|\Enlivy\Enums\Invoice\Types>,
     *     currency?: string,
     *     source?: 'internal'|'external',
     *     organization_user_id?: string,
     *     product_ids?: string|array<string>,
     *     network_exchange?: 'not_available'|'available'|'available_scheduled'|'not_exchanged'
     *         |'not_exchanged_and_not_scheduled'|'exchanged',
     *     tax_total_source?: 'determined'|'stated'|\Enlivy\Enums\Tax\DocumentTaxSources,
     *     peppol_exchange_push_option?: string,
     *     peppol_exchange_pushed?: string,
     *     is_api_charge?: bool,
     *     api_charged_organization_id?: string,
     *     q?: string,
     *     bank_account_id?: string|array<string>,
     *     total?: int|float|string,
     *     total_from?: int|float|string,
     *     total_to?: int|float|string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::LIST_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - send both ends of a range, or neither: one alone is refused. They are `paid_at_from` and `paid_at_to`,
     *   `issued_at_from` and `issued_at_to`, `due_at_from` and `due_at_to`, `created_at_from` and `created_at_to`,
     *   `updated_at_from` and `updated_at_to`
     * @return Collection<Invoice>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Invoice> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Invoice
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Invoice */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     status: 'approval_required'|'draft'|'scheduled'|'pending'|'sent_email'|'sent_physical'|'payment_partial'
     *         |'paid'|'solved'|'overdue'|'cancelled'|\Enlivy\Enums\Invoice\Statuses,
     *     currency: string,
     *     organization_receiver_user_id?: string|null,
     *     payment_method?: 'bank_transfer'|'card_payment'|'stripe_card_payment'|'paypal'|'cash'|'paid_by_personal_funds'
     *         |\Enlivy\Enums\PaymentMethod|null,
     *     line_items?: array<array{
     *         name_lang_map?: array<string, string>,
     *         unit_code?: string|null,
     *         order?: int,
     *         organization_product_id?: string,
     *         type?: string|null,
     *         quantity?: int|float|string,
     *         price?: int|float|string,
     *         discount?: int|float|string,
     *         has_billing_period?: bool,
     *         billing_period_started_at?: string|null,
     *         billing_period_ended_at?: string|null,
     *         invoice_schema_map?: array{classification_identifier_cpv?: string|null}|null,
     *         organization_tax_class_id?: string,
     *         organization_tax_rate_id?: string,
     *         tax_scheme?: 'oss_union'|null,
     *         tax_consumption_country_code?: string|null,
     *         advance_organization_invoice_id?: string|null,
     *         _tax?: TaxFields,
     *         sub_total?: int|float|string|null,
     *     }>,
     *     organization_invoice_id?: string|null,
     *     organization_bank_account_id?: string|null,
     *     organization_invoice_prefix_id?: string|null,
     *     organization_invoice_prefix?: string,
     *     organization_sender_user_id?: string|null,
     *     organization_receiver_user_address_id?: string|null,
     *     organization_receiver_shipping_user_address_id?: string|null,
     *     organization_contract_id?: string|null,
     *     delivery_method?: 'email'|'delegate'|\Enlivy\Enums\Invoice\DeliveryMethods|null,
     *     delivery_method_information?: array<string, mixed>,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     source?: 'internal'|'external',
     *     type?: 'standard'|'reversal'|'proforma'|'advance'|\Enlivy\Enums\Invoice\Types,
     *     issued_at?: string|null,
     *     due_at?: string|null,
     *     paid_at?: string|null,
     *     note_lang_map?: array<string, mixed>,
     *     receiver_information?: array<string, mixed>|null,
     *     receiver_organization_information?: array<string, mixed>|null,
     *     receiver_country_code?: string|null,
     *     sender_information?: array<string, mixed>|null,
     *     sender_organization_information?: array<string, mixed>|null,
     *     sender_country_code?: string|null,
     *     is_tax_charged?: bool,
     *     sender_applies_cash_accounting?: bool|null,
     *     taxes?: array<array{
     *         deduction_rate?: int|float|string|null,
     *         organization_tax_class_id: string,
     *         organization_tax_rate_id?: string|null,
     *         scheme?: 'oss_union'|null,
     *         consumption_country_code?: string|null,
     *         amount?: int|float|string,
     *         taxable_amount?: int|float|string|null,
     *         is_vat_exempt?: bool|null,
     *         vatex_code?: value-of<\Enlivy\Enums\Tax\PeppolVatexCodes>|\Enlivy\Enums\Tax\PeppolVatexCodes|null,
     *     }>,
     *     peppol_project_reference?: string|null,
     *     peppol_purchase_order_reference?: string|null,
     *     peppol_sales_order_reference?: string|null,
     *     source_file_name?: string,
     *     payment_provider_reference?: string|null,
     *     organization_user_payment_method_id?: string|null,
     *     receiver_has_custom_identity?: bool,
     *     receiver_custom_identity_is_business?: bool|null,
     *     receiver_custom_identity_organization_type?: string|null,
     *     receiver_custom_identity_name?: string|null,
     *     sender_has_custom_identity?: bool,
     *     sender_custom_identity_is_business?: bool|null,
     *     sender_custom_identity_organization_type?: string|null,
     *     sender_custom_identity_name?: string|null,
     *     number?: string|null,
     *     bank_account_payment_qr_types?: array<'iso_20022'|'ropay'|'sepa'|\Enlivy\Enums\BankAccount\PaymentQRTypes>
     *         |null,
     *     organization_cash_register_z_report_id?: string|null,
     *     locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro'|null,
     *     locale_list?: array<'da'|'de'|'en'|'fr'|'nl'|'ro'>|null,
     *     sub_total?: int|float|string|null,
     *     tax_total?: int|float|string|null,
     *     discount?: int|float|string|null,
     *     total?: int|float|string|null,
     *     file?: \CURLFile|\CURLStringFile,
     *     organization_sender_user?: OrganizationUserFields,
     *     organization_receiver_user?: OrganizationUserFields,
     *     organization_receiver_user_address?: OrganizationReceiverUserAddressFields|null,
     *     organization_bank_account?: OrganizationBankAccountFields|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `organization_invoice_prefix_id`: the series the number comes from. With neither it nor
     *   `organization_invoice_prefix` nor a `number` of your own, the invoice never gets a number. With it, the number
     *   is given once the status is past `draft`, `scheduled` and `approval_required`
     * - `taxes`: read only where `source` is `external`, for an invoice sent without `line_items`. Beside them, a row
     *   states the `amount` or the `deduction_rate` of a tax the lines of an inbound invoice carry, and any other row
     *   is refused
     * In some cases:
     * - `organization_receiver_user_id` is required without `organization_receiver_user`, unless `direction` is
     *   `inbound`, and refused with `organization_receiver_user`
     * - `payment_method` and `line_items` are required unless `source` is `external`
     * - `line_items.*.type` is required without `organization_product_id`
     * - `receiver_custom_identity_is_business` and `receiver_custom_identity_name` are required when
     *   `receiver_has_custom_identity` is `true`
     * - `sender_custom_identity_is_business` and `sender_custom_identity_name` are required when
     *   `sender_has_custom_identity` is `true`
     * - `organization_sender_user.name` and `organization_receiver_user.name` are required for a business role
     * - `organization_sender_user.first_name`, `organization_sender_user.last_name`,
     *   `organization_receiver_user.first_name` and `organization_receiver_user.last_name` are required for a role of
     *   a person
     * - `organization_sender_user.payment_stripe_customer_id` and
     *   `organization_receiver_user.payment_stripe_customer_id` are required with `payment_stripe_customer_ids`, and
     *   one of `payment_stripe_customer_ids`
     * - `organization_sender_user.payment_stripe_customer_ids` and
     *   `organization_receiver_user.payment_stripe_customer_ids` are required with `payment_stripe_customer_id`
     * - `line_items.*.tax_scheme` and `line_items.*.tax_consumption_country_code` are sent together
     * - `taxes.*.scheme` and `taxes.*.consumption_country_code` are sent together
     * - `line_items.*.organization_tax_class_id` and `line_items.*.organization_tax_rate_id` are refused with `_tax`
     * - `line_items.*.advance_organization_invoice_id` is refused when `type` is `reversal`, `proforma` or `advance`
     * - `line_items.*.sub_total` is ignored unless `source` is `external`, and ignored unless `direction` is `inbound`
     * - `organization_bank_account_id`, `organization_sender_user_id` and `organization_receiver_user_address_id` are
     *   refused with the field of the same name without `_id`
     * - `organization_invoice_prefix_id` is refused with `organization_invoice_prefix`, and a prefix of the type of
     *   the invoice
     * - `issued_at` is at most tomorrow unless the status is scheduled
     * - `sender_applies_cash_accounting` and `taxes.*.deduction_rate` are refused unless `direction` is `inbound`
     * - `taxes` is ignored unless `source` is `external`, and refused for an external invoice that charges no tax
     * - `source_file_name` is refused with `file`
     * - `payment_provider_reference` and `organization_user_payment_method_id` are refused unless `payment_method` is
     *   `stripe_card_payment`
     * - `bank_account_payment_qr_types` is ignored unless `payment_method` is `bank_transfer`
     * - `organization_cash_register_z_report_id` is refused unless `direction` is `outbound`, and refused when `type`
     *   is `reversal` or `proforma`
     * - `locale_list` is refused when `source` is `external`
     * - `sub_total`, `tax_total`, `discount` and `total` are ignored unless `source` is `external`
     * - `organization_sender_user.address_iso_3166`, `organization_receiver_user.address_iso_3166` and
     *   `organization_receiver_user_address.address_iso_3166` are each a subdivision of `country_code`
     * - `organization_sender_user.national_identifier` and `organization_receiver_user.national_identifier` are
     *   refused for a business role
     */
    public function create(array $params, ?RequestOptions $opts = null): Invoice
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Invoice */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     organization_invoice_id?: string|null,
     *     organization_bank_account_id?: string|null,
     *     organization_invoice_prefix_id?: string|null,
     *     organization_invoice_prefix?: string,
     *     organization_sender_user_id?: string|null,
     *     organization_receiver_user_id?: string|null,
     *     organization_receiver_user_address_id?: string|null,
     *     organization_receiver_shipping_user_address_id?: string|null,
     *     organization_contract_id?: string|null,
     *     status?: 'approval_required'|'draft'|'scheduled'|'pending'|'sent_email'|'sent_physical'|'payment_partial'
     *         |'paid'|'solved'|'overdue'|'cancelled'|\Enlivy\Enums\Invoice\Statuses,
     *     payment_method?: 'bank_transfer'|'card_payment'|'stripe_card_payment'|'paypal'|'cash'|'paid_by_personal_funds'
     *         |\Enlivy\Enums\PaymentMethod,
     *     delivery_method?: 'email'|'delegate'|\Enlivy\Enums\Invoice\DeliveryMethods|null,
     *     delivery_method_information?: array<string, mixed>,
     *     currency?: string,
     *     direction?: 'inbound'|'outbound'|\Enlivy\Enums\Receipt\Directions,
     *     source?: 'internal'|'external',
     *     type?: 'standard'|'reversal'|'proforma'|'advance'|\Enlivy\Enums\Invoice\Types,
     *     issued_at?: string|null,
     *     due_at?: string|null,
     *     paid_at?: string|null,
     *     note_lang_map?: array<string, mixed>,
     *     receiver_information?: array<string, mixed>|null,
     *     receiver_organization_information?: array<string, mixed>|null,
     *     receiver_country_code?: string|null,
     *     sender_information?: array<string, mixed>|null,
     *     sender_organization_information?: array<string, mixed>|null,
     *     sender_country_code?: string|null,
     *     is_tax_charged?: bool,
     *     sender_applies_cash_accounting?: bool|null,
     *     taxes?: array<array{
     *         deduction_rate?: int|float|string|null,
     *         id?: string,
     *         _deleted?: bool,
     *         organization_tax_class_id?: string,
     *         organization_tax_rate_id?: string|null,
     *         scheme?: 'oss_union'|null,
     *         consumption_country_code?: string|null,
     *         amount?: int|float|string,
     *         taxable_amount?: int|float|string|null,
     *         is_vat_exempt?: bool|null,
     *         vatex_code?: value-of<\Enlivy\Enums\Tax\PeppolVatexCodes>|\Enlivy\Enums\Tax\PeppolVatexCodes|null,
     *     }>,
     *     peppol_project_reference?: string|null,
     *     peppol_purchase_order_reference?: string|null,
     *     peppol_sales_order_reference?: string|null,
     *     source_file_name?: string,
     *     payment_provider_reference?: string|null,
     *     organization_user_payment_method_id?: string|null,
     *     receiver_has_custom_identity?: bool,
     *     receiver_custom_identity_is_business?: bool|null,
     *     receiver_custom_identity_organization_type?: string|null,
     *     receiver_custom_identity_name?: string|null,
     *     sender_has_custom_identity?: bool,
     *     sender_custom_identity_is_business?: bool|null,
     *     sender_custom_identity_organization_type?: string|null,
     *     sender_custom_identity_name?: string|null,
     *     line_items?: array<array{
     *         id?: string|null,
     *         name_lang_map?: array<string, string>,
     *         unit_code?: string|null,
     *         order?: int,
     *         organization_product_id?: string,
     *         type?: string|null,
     *         quantity?: int|float|string|null,
     *         price?: int|float|string,
     *         discount?: int|float|string,
     *         has_billing_period?: bool,
     *         billing_period_started_at?: string|null,
     *         billing_period_ended_at?: string|null,
     *         invoice_schema_map?: array{classification_identifier_cpv?: string|null}|null,
     *         organization_tax_class_id?: string,
     *         organization_tax_rate_id?: string,
     *         tax_scheme?: 'oss_union'|null,
     *         tax_consumption_country_code?: string|null,
     *         advance_organization_invoice_id?: string|null,
     *         _tax?: TaxFields,
     *         sub_total?: int|float|string|null,
     *         _deleted?: bool,
     *     }>,
     *     number?: string|null,
     *     bank_account_payment_qr_types?: array<'iso_20022'|'ropay'|'sepa'|\Enlivy\Enums\BankAccount\PaymentQRTypes>
     *         |null,
     *     organization_cash_register_z_report_id?: string|null,
     *     locale?: 'da'|'de'|'en'|'fr'|'nl'|'ro'|null,
     *     locale_list?: array<'da'|'de'|'en'|'fr'|'nl'|'ro'>|null,
     *     sub_total?: int|float|string|null,
     *     tax_total?: int|float|string|null,
     *     discount?: int|float|string|null,
     *     total?: int|float|string|null,
     *     file?: \CURLFile|\CURLStringFile,
     *     organization_sender_user?: OrganizationUserFields,
     *     organization_receiver_user?: OrganizationUserFields,
     *     organization_receiver_user_address?: OrganizationReceiverUserAddressFields|null,
     *     organization_bank_account?: OrganizationBankAccountFields|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `organization_invoice_prefix_id`: the series the number comes from. With neither it nor
     *   `organization_invoice_prefix` nor a `number` of your own, the invoice never gets a number. With it, the number
     *   is given once the status is past `draft`, `scheduled` and `approval_required`
     * Rows already stored:
     * - `taxes`: read only where `source` is `external`. On an invoice without lines, a row with the `id` of a stored
     *   one changes it, one without `id` is added beside the stored ones, and one with `id` and `_deleted` is removed.
     *   Where the invoice has lines, they decide its taxes: on an inbound one a row changes the `amount` and the
     *   `deduction_rate` of a tax the lines carry, any other tax is refused and `_deleted` does nothing, and on an
     *   outbound one any row is refused
     * - `line_items`: a row with the `id` of a stored one changes it, one without `id` is added beside the stored
     *   ones, and one with `id` and `_deleted` is removed. What you leave out stays
     * In some cases:
     * - `organization_sender_user_id` is required when the direction becomes inbound and the invoice has no sender,
     *   and refused with `organization_sender_user`
     * - `organization_receiver_user_id` is required when the direction becomes outbound and the invoice has no
     *   receiver, and refused with `organization_receiver_user`
     * - `taxes.*.id` is required when `_deleted` is `true`
     * - `receiver_custom_identity_is_business` and `receiver_custom_identity_name` are required when
     *   `receiver_has_custom_identity` is `true`
     * - `sender_custom_identity_is_business` and `sender_custom_identity_name` are required when
     *   `sender_has_custom_identity` is `true`
     * - `line_items.*.type` is required without `id` and `organization_product_id`
     * - `organization_sender_user.name` and `organization_receiver_user.name` are required for a business role
     * - `organization_sender_user.first_name`, `organization_sender_user.last_name`,
     *   `organization_receiver_user.first_name` and `organization_receiver_user.last_name` are required for a role of
     *   a person
     * - `organization_sender_user.payment_stripe_customer_id` and
     *   `organization_receiver_user.payment_stripe_customer_id` are required with `payment_stripe_customer_ids`, and
     *   one of `payment_stripe_customer_ids`
     * - `organization_sender_user.payment_stripe_customer_ids` and
     *   `organization_receiver_user.payment_stripe_customer_ids` are required with `payment_stripe_customer_id`
     * - `taxes.*.scheme` and `taxes.*.consumption_country_code` are sent together
     * - `line_items.*.tax_scheme` and `line_items.*.tax_consumption_country_code` are sent together
     * - `organization_bank_account_id` and `organization_receiver_user_address_id` are refused with the field of the
     *   same name without `_id`
     * - `organization_invoice_prefix_id` is refused with `organization_invoice_prefix`, and a prefix of the type of
     *   the invoice
     * - `issued_at` is at most tomorrow unless the status is scheduled
     * - `sender_applies_cash_accounting` and `taxes.*.deduction_rate` are refused unless `direction` is `inbound`
     * - `taxes` is ignored unless `source` is `external`, and refused for an external invoice that charges no tax
     * - `source_file_name` is refused with `file`
     * - `payment_provider_reference` and `organization_user_payment_method_id` are refused unless `payment_method` is
     *   `stripe_card_payment`
     * - `line_items.*.organization_tax_class_id` and `line_items.*.organization_tax_rate_id` are refused with `_tax`
     * - `line_items.*.advance_organization_invoice_id` is refused when `type` is `reversal`, `proforma` or `advance`
     * - `line_items.*.sub_total` is ignored unless `source` is `external`, and ignored unless `direction` is `inbound`
     * - `bank_account_payment_qr_types` is ignored unless `payment_method` is `bank_transfer`
     * - `organization_cash_register_z_report_id` is refused unless `direction` is `outbound`, and refused when `type`
     *   is `reversal` or `proforma`
     * - `locale_list` is refused when `source` is `external`
     * - `sub_total`, `tax_total`, `discount` and `total` are ignored unless `source` is `external`
     * - `organization_sender_user.address_iso_3166`, `organization_receiver_user.address_iso_3166` and
     *   `organization_receiver_user_address.address_iso_3166` are each a subdivision of `country_code`
     * - `organization_sender_user.national_identifier` and `organization_receiver_user.national_identifier` are
     *   refused for a business role
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): Invoice
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Invoice */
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
     *     message: string,
     *     send_to?: string|null,
     *     locale?: string,
     *     type?: 'pdf'|'ro_xml',
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `send_to` is required when the receiver has no email address
     */
    public function email(string $id, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/email"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Email the customer a link to pay this invoice online, without signing in. Only for an open invoice the
     * organization issued in Enlivy; the API answers 422 with the reason otherwise.
     *
     * @param array{
     *     send_to?: string|null,
     *     message?: string|null,
     *     locale?: string,
     *     type?: 'pdf'|'ro_xml',
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `send_to` is required when the receiver has no email address
     */
    public function sendPaymentLink(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/payment-link"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Push an invoice to a tax-authority e-invoicing network. Pass an optional
     * `document_type_code` (`380` commercial invoice, `381` credit note) to
     * override the document type inferred from the invoice.
     *
     * @param array{
     *     document_type_code?: '380'|'381'|'751'|\Enlivy\Enums\NetworkExchange\DocumentTypeCodes|null,
     *     organization_id?: string|null,
     * } $params
     */
    public function peppolPush(string $id, string $institution, array $params = [], ?RequestOptions $opts = null): InvoiceNetworkExchange
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var InvoiceNetworkExchange */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/peppol/{$this->segment($institution)}"), $params, $opts, InvoiceNetworkExchange::class);
    }

    /**
     * Get an invoice's e-invoicing status on a tax-authority network, with a
     * filing preview when it has not yet been pushed. Accepts the same optional
     * `document_type_code` override as the push. ANAF only.
     *
     * @param array{
     *     document_type_code?: '380'|'381'|'751'|\Enlivy\Enums\NetworkExchange\DocumentTypeCodes,
     *     organization_id?: string|null,
     * } $params
     */
    public function peppolStatus(string $id, string $institution, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/peppol/{$this->segment($institution)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Charge the invoice off-session against a stored payment method.
     *
     * A charge that does not go through throws an `ApiException`: a 402 when it failed or the customer has to
     * confirm it, a 409 when the invoice is paid or being charged already. The outcome is in
     * `getBody()['meta']['charge_result']`: `status`, `error_code`, `error_message` and `next_action_url`.
     *
     * @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params
     */
    public function charge(string $id, array $params = [], ?RequestOptions $opts = null): Invoice
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Invoice */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/charge"), $params, $opts);
    }

    /**
     * Refund a paid invoice, generating a reversal (credit-note) invoice.
     * Omit `line_items` for a full refund; pass them to refund partially.
     *
     * A refund that does not go through throws an `ApiException` with a 402, and nothing is credited. The outcome is in
     * `getBody()['meta']['refund_result']`: `status`, `error_code` and `error_message`. Among the codes:
     * `not_paid` for an invoice that is not paid, `not_issued` for one not issued, `invalid_type` for a credit note,
     * `zero_total` for an invoice of nothing, `nothing_to_refund` once every line is refunded,
     * `refund_prefix_not_configured` without a series for credit notes and `non_production_organization` in a sandbox.
     * A refund Stripe does not make carries Stripe's own code.
     *
     * @param array{
     *     reason?: string|null,
     *     note_lang_map?: array<string, mixed>|null,
     *     organization_invoice_prefix_id?: string|null,
     *     line_items?: array<array{organization_invoice_line_item_id?: string, quantity?: int|float|string}>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `line_items.*.organization_invoice_line_item_id` and `line_items.*.quantity` are required with `line_items`
     */
    public function refund(string $id, array $params = [], ?RequestOptions $opts = null): Invoice
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Invoice */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/refund"), $params, $opts);
    }

    /**
     * Issue a standard invoice from a proforma.
     *
     * @param array{
     *     organization_invoice_prefix_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function issueInvoice(string $id, array $params = [], ?RequestOptions $opts = null): Invoice
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Invoice */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/issue-invoice"), $params, $opts);
    }

    /**
     * Issue a receipt for the invoice.
     *
     * @param array{organization_bank_account_id?: string|null, organization_id?: string|null} $params
     */
    public function issueReceipt(string $id, array $params = [], ?RequestOptions $opts = null): Receipt
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Receipt */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/issue-receipt"), $params, $opts, Receipt::class);
    }

    /**
     * `confirm` the tax treatment Enlivy determined for a bill recorded from outside, or state another in `taxes`,
     * one row at a rate of zero.
     *
     * @param array{
     *     confirm?: bool,
     *     taxes?: array<array{organization_tax_class_id: string, organization_tax_rate_id: string}>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `taxes`: what you send takes the place of every stored row, so send them all
     * In some cases:
     * - `confirm` is required without `taxes`, and refused with `taxes`
     * - `taxes` is required without `confirm`
     */
    public function updateTaxTreatment(string $id, array $params, ?RequestOptions $opts = null): Invoice
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Invoice */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/tax-treatment"), $params, $opts);
    }
}
