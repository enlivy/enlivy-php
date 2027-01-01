<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Tax;

use Enlivy\EnlivyObject;
use Enlivy\Service\AbstractService;
use Enlivy\Util\RequestOptions;

class TaxFilingService extends AbstractService
{
    protected const string RESOURCE = 'tax-filings';

    /**
     * What Enlivy does for each tax return of the organization's country, and whether the return applies to it.
     *
     * @param array{organization_id?: string|null} $params
     */
    public function coverage(array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/coverage'), $params, $opts, EnlivyObject::class);
    }

    /**
     * Set every return that starts between `period_start_from` and `period_start_to`, 12 months at most,
     * beside what it must agree with, and list what the kept files contradict in themselves. Writes nothing.
     *
     * @param array{
     *     period_start_from: string,
     *     period_start_to: string,
     *     return_key?: string,
     *     organization_id?: string|null,
     * } $params
     */
    public function reconciliations(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . '/reconciliations'), $params, $opts, EnlivyObject::class);
    }
}
