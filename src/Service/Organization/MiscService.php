<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\EnlivyObject;
use Enlivy\Organization\MessageDelivery;
use Enlivy\Service\AbstractService;
use Enlivy\Util\RequestOptions;

class MiscService extends AbstractService
{
    protected const string RESOURCE = 'misc';

    public function calculateTaxTotal(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/calculate-tax-total'), $params, $opts);
    }

    public function calculateCurrencyConversion(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/calculate-currency-conversion'), $params, $opts);
    }

    /**
     * What a checkout session for this order and buyer would charge, priced exactly as creating one does and
     * never saved. The buyer is `organization_receiver_user_id`, or `country_code` with `is_business_entity`
     * before they are a customer. Needs the billing schedules pack.
     *
     * @param array{
     *     organization_id?: string,
     *     organization_billing_package_id: string,
     *     organization_billing_package_subscription_term_id?: string,
     *     organization_billing_package_payment_plan_id?: string,
     *     line_quantities?: list<array{id: string, quantity: int}>,
     *     selected_group_items?: list<array{id: string, quantity?: int}>,
     *     currency?: string,
     *     start_at?: string,
     *     organization_receiver_user_id?: string,
     *     country_code?: string,
     *     is_business_entity?: bool,
     *     is_eu_vat_registered?: bool,
     *     iso_3166?: string,
     *     zip_code?: string,
     * } $params
     */
    public function calculateBillingPackagePrice(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/calculate-billing-package-price'), $params, $opts);
    }

    public function calculateDueDate(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/calculate-due-date'), $params, $opts);
    }

    /**
     * Pick the tax class a product of this type should be charged under.
     *
     * Takes a required `type` (a product type) and returns
     * `{ tax_class_id: string|null, tax_category: string }`.
     */
    public function determineTaxClassId(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/determine-tax-class-id'), $params, $opts);
    }

    public function determineTaxRateId(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/determine-tax-rate-id'), $params, $opts);
    }

    /**
     * Determine whether tax is charged for a sale, given the receiver context.
     *
     * Accepts `organization_receiver_user_id`, or an ad-hoc receiver via
     * `country_code` / `is_business_entity` / `is_eu_vat_registered` (all optional).
     * Returns `{ is_tax_charged: bool, reason: string, needs_attention: bool }` —
     * `reason` is a {@see \Enlivy\Enums\Tax\TaxApplicabilityReasons} value.
     */
    public function determineIsTaxCharged(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/determine-is-tax-charged'), $params, $opts);
    }

    /**
     * Check an email against the blocklist without submitting a form. Answers
     * `{ is_blocked, type, source, value, reason }`; every field but
     * `is_blocked` is null when nothing matched.
     *
     * A blocked address matches either as itself or by its domain, so `type`
     * tells you which rule caught it.
     */
    public function determineIsEmailBlocked(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/determine-is-email-blocked'), $params, $opts);
    }

    /**
     * Same answer shape as {@see self::determineIsEmailBlocked()}. Pass
     * `country_code` when `value` is not in international form — matching is
     * done on the normalized number, not the string you send.
     */
    public function determineIsPhoneNumberBlocked(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/determine-is-phone-number-blocked'), $params, $opts);
    }

    public function testEmail(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/test-email'), $params, $opts);
    }

    public function translate(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/translate'), $params, $opts);
    }

    /**
     * Tax-threshold monitors (registration/nexus thresholds) for the
     * organization. Returns a raw snapshot.
     */
    public function taxMonitors(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/tax-monitors'), $params, $opts);
    }

    public function determinePayslipLineCodes(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/determine-payslip-line-codes'), $params, $opts);
    }

    /**
     * The tax treatment a document would carry before it is saved, as the invoice include `tax_treatment` answers
     * it after: a `reason`, a {@see \Enlivy\Enums\Tax\TaxTreatmentReasons} value, with its `taxes`, or the `gap`
     * that keeps Enlivy from deciding.
     */
    public function determineTaxTreatment(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/determine-tax-treatment'), $params, $opts, EnlivyObject::class);
    }

    /**
     * The bank an `iban` names. `bic` and `bank_name` are null when the directory does not list it.
     */
    public function determineBank(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/determine-bank'), $params, $opts, EnlivyObject::class);
    }

    /**
     * A link to upload a record's file to, for a `model` and its `extension`. Send the file to the link, then name it
     * as `source_file_name` on the record.
     */
    public function createUploadLink(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/upload-links'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Text your own verified phone from an SMS connection.
     */
    public function testSms(array $params, ?RequestOptions $opts = null): MessageDelivery
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var MessageDelivery */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/test-sms'), $params, $opts, MessageDelivery::class);
    }
}
