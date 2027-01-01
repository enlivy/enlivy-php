<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\ServiceIntegration;

use Enlivy\EnlivyObject;
use Enlivy\Service\AbstractService;
use Enlivy\Util\RequestOptions;

class ServiceIntegrationSlackService extends AbstractService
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

        return $this->request('POST', $this->orgPath($orgId, 'service-integration/slack/connect'), $params, $opts);
    }
}
