<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\EnlivyObject;
use Enlivy\Service\AbstractService;
use Enlivy\Util\RequestOptions;

class MatchService extends AbstractService
{
    protected const string RESOURCE = 'match';

    /**
     * @param array{
     *     data: string,
     *     limit?: int,
     *     locale?: string,
     *     organization_id?: string|null,
     * } $params
     */
    public function run(string $entityAlias, array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($entityAlias)}"), $params, $opts);
    }
}
