<?php

declare(strict_types=1);

namespace Enlivy\Service\Concern;

use Enlivy\EnlivyObject;
use Enlivy\Util\RequestOptions;

/**
 * @internal
 */
trait HasRecordRestore
{
    /** @param array{organization_id?: string|null, include?: string|array<value-of<self::AVAILABLE_INCLUDES>>} $params */
    public function restore(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, static::RESOURCE . "/restore/{$this->segment($id)}"), $params, $opts);
    }
}
