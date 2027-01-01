<?php

declare(strict_types=1);

namespace Enlivy\Service\Concern;

use Enlivy\EnlivyObject;
use Enlivy\Util\RequestOptions;

/**
 * For an endpoint that answers `{"status": "ok"}`; `HasRecordRestore` is for one that answers the record.
 *
 * @internal
 */
trait HasRestore
{
    /** @param array{organization_id?: string|null} $params */
    public function restore(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, static::RESOURCE . "/restore/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
