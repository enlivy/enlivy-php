<?php

declare(strict_types=1);

namespace Enlivy\Service\ClientPortal;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\UserPaymentMethod;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Util\RequestOptions;

/**
 * Client Portal service for a customer to manage their own payment methods.
 */
class PaymentMethodService extends AbstractPortalService
{
    use HasFilters;

    protected const ?string RESOURCE_CLASS = UserPaymentMethod::class;

    public const array AVAILABLE_FILTERS = [
        'payment_provider',
        'type',
        'origin',
        'status',
        'is_default',
    ];

    /**
     * @param array{
     *     payment_provider?: 'stripe'|'paypal'|\Enlivy\Enums\Payment\PaymentProvider,
     *     type?: 'card'|'apple_pay'|'google_pay'|'paypal'|'sepa_debit'|'us_bank_account'|'bacs_debit'|'ach_debit'
     *         |'klarna'|'ideal'|\Enlivy\Enums\Payment\PaymentMethodType,
     *     origin?: 'platform_setup'|'imported_off_platform'|'manual_entry'|'api_bind'
     *         |\Enlivy\Enums\Payment\PaymentMethodOrigin,
     *     status?: 'active'|'inactive'|'expired'|'requires_verification'|'removed_by_user'|'removed_by_admin'
     *         |'removed_by_provider'|\Enlivy\Enums\Payment\PaymentMethodStatus,
     *     is_default?: bool,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     organization_id?: string|null,
     * } $params
     * @return Collection<UserPaymentMethod>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<UserPaymentMethod> */
        return $this->requestCollection('GET', $this->portalPath($orgId, 'payment-methods'), $params, $opts);
    }

    /**
     * @param array{
     *     payment_provider: 'stripe'|'paypal'|\Enlivy\Enums\Payment\PaymentProvider,
     *     type: 'card'|'apple_pay'|'google_pay'|'paypal'|'sepa_debit'|'us_bank_account'|'bacs_debit'|'ach_debit'
     *         |'klarna'|'ideal'|\Enlivy\Enums\Payment\PaymentMethodType,
     *     is_default?: bool|null,
     *     alias?: string|null,
     *     stripe_data?: array{
     *         stripe_account_id: string,
     *         stripe_customer_id: string,
     *         stripe_payment_method_id: string,
     *         stripe_setup_intent_id?: string|null,
     *         stripe_mandate_id?: string|null,
     *         fingerprint?: string|null,
     *         raw_metadata?: array<string, mixed>|null,
     *     },
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `stripe_data` is required when `payment_provider` is `stripe`, and refused otherwise
     */
    public function create(array $params, ?RequestOptions $opts = null): UserPaymentMethod
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserPaymentMethod */
        return $this->request('POST', $this->portalPath($orgId, 'payment-methods'), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function setupIntent(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->portalPath($orgId, 'payment-methods/setup-intent'), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): UserPaymentMethod
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserPaymentMethod */
        return $this->request('GET', $this->portalPath($orgId, "payment-methods/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->portalPath($orgId, "payment-methods/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function setAsDefault(string $id, array $params = [], ?RequestOptions $opts = null): UserPaymentMethod
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserPaymentMethod */
        return $this->request('POST', $this->portalPath($orgId, "payment-methods/{$this->segment($id)}/set-as-default"), $params, $opts);
    }
}
