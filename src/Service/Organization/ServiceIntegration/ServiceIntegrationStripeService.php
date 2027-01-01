<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\ServiceIntegration;

use Enlivy\EnlivyObject;
use Enlivy\Service\AbstractService;
use Enlivy\Util\RequestOptions;

class ServiceIntegrationStripeService extends AbstractService
{
    /**
     * @param array{
     *     success_url: string,
     *     failed_url: string,
     *     organization_id?: string|null,
     * } $params
     */
    public function connect(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, 'service-integration/stripe/connect'), $params, $opts);
    }

    /**
     * Currencies detected on the connected Stripe account.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function detectedCurrencies(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, 'service-integration/stripe/detected-currencies'), $params, $opts);
    }

    /**
     * @param array{
     *     name: string,
     *     currency: string,
     *     sync_from?: string|null,
     *     trigger_initial_sync?: bool|null,
     *     organization_id?: string|null,
     * } $params
     */
    public function createBankAccount(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, 'service-integration/stripe/bank-accounts'), $params, $opts);
    }
}
