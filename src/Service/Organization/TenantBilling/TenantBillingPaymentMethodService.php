<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\TenantBilling;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\UserPaymentMethod;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * The cards the organization pays its own Enlivy subscription with — not the
 * payment methods its customers pay it with. Those live on
 * {@see \Enlivy\Service\Organization\UserPaymentMethodService}.
 */
class TenantBillingPaymentMethodService extends AbstractService
{
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'tenant-billing/payment-methods';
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
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<UserPaymentMethod>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<UserPaymentMethod> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     stripe_data: array{
     *         stripe_payment_method_id: string,
     *         stripe_setup_intent_id?: string|null,
     *         stripe_mandate_id?: string|null,
     *     },
     *     is_default?: bool|null,
     *     alias?: string|null,
     *     notes?: string|null,
     *     display_metadata?: array<string, mixed>|null,
     *     expires_at?: string|null,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(array $params, ?RequestOptions $opts = null): UserPaymentMethod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserPaymentMethod */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function setupIntent(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . '/setup-intent'), $params, $opts, EnlivyObject::class);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): UserPaymentMethod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserPaymentMethod */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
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
    public function update(string $id, array $params, ?RequestOptions $opts = null): UserPaymentMethod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserPaymentMethod */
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
    public function setAsDefault(string $id, array $params = [], ?RequestOptions $opts = null): UserPaymentMethod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserPaymentMethod */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/set-as-default"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function restore(string $id, array $params = [], ?RequestOptions $opts = null): UserPaymentMethod
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var UserPaymentMethod */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/restore"), $params, $opts);
    }
}
