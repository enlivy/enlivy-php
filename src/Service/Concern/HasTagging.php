<?php

declare(strict_types=1);

namespace Enlivy\Service\Concern;

use Enlivy\EnlivyObject;
use Enlivy\Util\RequestOptions;

/**
 * @internal
 */
trait HasTagging
{
    /** @param array{organization_id?: string|null} $params */
    public function addTag(string $id, string $tagId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('PUT', $this->orgPath($orgId, static::RESOURCE . "/{$this->segment($id)}/tag/{$this->segment($tagId)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function removeTag(string $id, string $tagId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('DELETE', $this->orgPath($orgId, static::RESOURCE . "/{$this->segment($id)}/tag/{$this->segment($tagId)}"), $params, $opts);
    }
}
