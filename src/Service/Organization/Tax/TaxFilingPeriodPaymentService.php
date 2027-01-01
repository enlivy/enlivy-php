<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Tax;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\TaxFilingPeriodPayment;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasEventTrails;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * Service for managing payments recorded against a tax filing period.
 *
 * Nested under a filing period: every method takes the filing-period id first.
 */
class TaxFilingPeriodPaymentService extends AbstractService
{
    use HasEventTrails;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'tax-filings/periods/payments';
    protected const ?string RESOURCE_CLASS = TaxFilingPeriodPayment::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'tax_filing_period',
        'bank_account',
    ];

    public const array AVAILABLE_FILTERS = [
        'status',
        'payment_type',
        'payment_date_from',
        'payment_date_to',
    ];

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     status?: 'pending'|'cleared'|'failed'|\Enlivy\Enums\Tax\FilingPeriodPaymentStatuses,
     *     payment_type?: 'payment'|'refund'|'advance'|'penalty'|'interest'|\Enlivy\Enums\Tax\FilingPeriodPaymentTypes,
     *     payment_date_from?: string,
     *     payment_date_to?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<TaxFilingPeriodPayment>
     */
    public function list(string $periodId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<TaxFilingPeriodPayment> */
        return $this->requestCollection('GET', $this->orgPath($orgId, "tax-filings/periods/{$this->segment($periodId)}/payments"), $params, $opts);
    }

    /**
     * @param array{
     *     payment_type: 'payment'|'refund'|'advance'|'penalty'|'interest'|\Enlivy\Enums\Tax\FilingPeriodPaymentTypes,
     *     payment_date: string,
     *     amount: int|float|string,
     *     payment_method?: 'bank_transfer'|'card_payment'|'stripe_card_payment'|'paypal'|'cash'|'paid_by_personal_funds'
     *         |\Enlivy\Enums\PaymentMethod|null,
     *     organization_bank_account_id?: string|null,
     *     currency?: string|null,
     *     organization_bank_transaction_id?: string|null,
     *     bank_transaction_connection_amount?: int|float|string|null,
     *     reference?: string|null,
     *     status?: 'pending'|'cleared'|'failed'|\Enlivy\Enums\Tax\FilingPeriodPaymentStatuses,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `organization_bank_account_id` is required when `payment_method` is `bank_transfer`
     * - `currency` is the currency of the filing period
     * - `bank_transaction_connection_amount` is refused when `organization_bank_transaction_id` is null
     * - `status` is `cleared` alone beside `organization_bank_transaction_id`
     */
    public function create(string $periodId, array $params, ?RequestOptions $opts = null): TaxFilingPeriodPayment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxFilingPeriodPayment */
        return $this->request('POST', $this->orgPath($orgId, "tax-filings/periods/{$this->segment($periodId)}/payments"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $periodId, string $paymentId, array $params = [], ?RequestOptions $opts = null): TaxFilingPeriodPayment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxFilingPeriodPayment */
        return $this->request('GET', $this->orgPath($orgId, "tax-filings/periods/{$this->segment($periodId)}/payments/{$this->segment($paymentId)}"), $params, $opts);
    }

    /**
     * @param array{
     *     payment_type?: 'payment'|'refund'|'advance'|'penalty'|'interest'|\Enlivy\Enums\Tax\FilingPeriodPaymentTypes,
     *     payment_date?: string,
     *     payment_method?: 'bank_transfer'|'card_payment'|'stripe_card_payment'|'paypal'|'cash'|'paid_by_personal_funds'
     *         |\Enlivy\Enums\PaymentMethod|null,
     *     organization_bank_account_id?: string|null,
     *     amount?: int|float|string,
     *     currency?: string|null,
     *     organization_bank_transaction_id?: string|null,
     *     bank_transaction_connection_amount?: int|float|string|null,
     *     reference?: string|null,
     *     status?: 'pending'|'cleared'|'failed'|\Enlivy\Enums\Tax\FilingPeriodPaymentStatuses,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `organization_bank_account_id` is required for the `payment_method` `bank_transfer` when the payment holds
     *   none
     * - `currency` is the currency of the filing period
     * - `bank_transaction_connection_amount` is taken beside a bank transaction
     * - `status` is `cleared` alone beside `organization_bank_transaction_id`
     */
    public function update(string $periodId, string $paymentId, array $params, ?RequestOptions $opts = null): TaxFilingPeriodPayment
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxFilingPeriodPayment */
        return $this->request('PUT', $this->orgPath($orgId, "tax-filings/periods/{$this->segment($periodId)}/payments/{$this->segment($paymentId)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $periodId, string $paymentId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, "tax-filings/periods/{$this->segment($periodId)}/payments/{$this->segment($paymentId)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function restore(string $periodId, string $paymentId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, "tax-filings/periods/{$this->segment($periodId)}/payments/restore/{$this->segment($paymentId)}"), $params, $opts, EnlivyObject::class);
    }
}
