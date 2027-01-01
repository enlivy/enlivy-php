<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\UserPaymentMethod;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class UserPaymentMethodService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const ?string RESOURCE_CLASS = UserPaymentMethod::class;

    public const array AVAILABLE_INCLUDES = [
        'organization_user',
        'stripe_data',
        'created_by_user',
        'deleted_by_user',
    ];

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
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<UserPaymentMethod>
     */
    public function list(string $userId, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<UserPaymentMethod> */
        return $this->requestCollection('GET', $this->orgPath($orgId, "users/{$this->segment($userId)}/payment-methods"), $params, $opts);
    }

    /**
     * @param array{
     *     payment_provider: 'stripe'|'paypal'|\Enlivy\Enums\Payment\PaymentProvider,
     *     type: 'card'|'apple_pay'|'google_pay'|'paypal'|'sepa_debit'|'us_bank_account'|'bacs_debit'|'ach_debit'
     *         |'klarna'|'ideal'|\Enlivy\Enums\Payment\PaymentMethodType,
     *     origin: 'platform_setup'|'imported_off_platform'|'manual_entry'|'api_bind'
     *         |\Enlivy\Enums\Payment\PaymentMethodOrigin,
     *     origin_metadata?: array<string, mixed>|null,
     *     is_default?: bool|null,
     *     alias?: string|null,
     *     status?: 'active'|'inactive'|'expired'|'requires_verification'|'removed_by_user'|'removed_by_admin'
     *         |'removed_by_provider'|\Enlivy\Enums\Payment\PaymentMethodStatus|null,
     *     notes?: string|null,
     *     display_metadata?: array<string, mixed>|null,
     *     expires_at?: string|null,
     *     stripe_data?: array{
     *         stripe_account_id: string,
     *         stripe_customer_id: string,
     *         stripe_payment_method_id?: string|null,
     *         stripe_setup_intent_id?: string|null,
     *         stripe_mandate_id?: string|null,
     *         fingerprint?: string|null,
     *         raw_metadata?: array<string, mixed>|null,
     *     },
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `stripe_data` is required when `payment_provider` is `stripe`, and refused otherwise
     */
    public function create(string $userId, array $params, ?RequestOptions $opts = null): UserPaymentMethod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserPaymentMethod */
        return $this->request('POST', $this->orgPath($orgId, "users/{$this->segment($userId)}/payment-methods"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $userId, string $paymentMethodId, array $params = [], ?RequestOptions $opts = null): UserPaymentMethod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserPaymentMethod */
        return $this->request('GET', $this->orgPath($orgId, "users/{$this->segment($userId)}/payment-methods/{$this->segment($paymentMethodId)}"), $params, $opts);
    }

    /**
     * @param array{
     *     alias?: string|null,
     *     status?: 'active'|'inactive'|'expired'|'requires_verification'|'removed_by_user'|'removed_by_admin'
     *         |'removed_by_provider'|\Enlivy\Enums\Payment\PaymentMethodStatus|null,
     *     notes?: string|null,
     *     display_metadata?: array<string, mixed>|null,
     *     expires_at?: string|null,
     *     origin_metadata?: array<string, mixed>|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $userId, string $paymentMethodId, array $params, ?RequestOptions $opts = null): UserPaymentMethod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserPaymentMethod */
        return $this->request('PUT', $this->orgPath($orgId, "users/{$this->segment($userId)}/payment-methods/{$this->segment($paymentMethodId)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $userId, string $paymentMethodId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, "users/{$this->segment($userId)}/payment-methods/{$this->segment($paymentMethodId)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function restore(string $userId, string $paymentMethodId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, "users/{$this->segment($userId)}/payment-methods/restore/{$this->segment($paymentMethodId)}"), $params, $opts, EnlivyObject::class);
    }

    /** @param array{stripe_customer_id: string, organization_id?: string|null} $params */
    public function importFromStripe(string $userId, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, "users/{$this->segment($userId)}/payment-methods/import-from-stripe"), $params, $opts, EnlivyObject::class);
    }

    /**
     * Bind an externally-created payment method (e.g. a Stripe PaymentMethod
     * tokenized off-platform) to the user.
     *
     * @param array{
     *     payment_provider: 'stripe'|\Enlivy\Enums\Payment\PaymentProvider,
     *     stripe_payment_method_id?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params In some cases:
     * - `stripe_payment_method_id` is required when `payment_provider` is `stripe`
     */
    public function bind(string $userId, array $params, ?RequestOptions $opts = null): UserPaymentMethod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserPaymentMethod */
        return $this->request('POST', $this->orgPath($orgId, "users/{$this->segment($userId)}/payment-methods/bind"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function setAsDefault(string $userId, string $paymentMethodId, array $params = [], ?RequestOptions $opts = null): UserPaymentMethod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserPaymentMethod */
        return $this->request('POST', $this->orgPath($orgId, "users/{$this->segment($userId)}/payment-methods/{$this->segment($paymentMethodId)}/set-as-default"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function syncFromStripe(string $userId, string $paymentMethodId, array $params = [], ?RequestOptions $opts = null): UserPaymentMethod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserPaymentMethod */
        return $this->request('POST', $this->orgPath($orgId, "users/{$this->segment($userId)}/payment-methods/{$this->segment($paymentMethodId)}/sync-from-stripe"), $params, $opts);
    }
}
