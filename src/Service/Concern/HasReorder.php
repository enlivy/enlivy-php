<?php

declare(strict_types=1);

namespace Enlivy\Service\Concern;

use Enlivy\EnlivyObject;
use Enlivy\ReorderedCollection;
use Enlivy\Util\RequestOptions;

/**
 * @internal
 *
 * @template T of EnlivyObject
 * @template TParams of array<string, mixed> The fields, which each service states on its `@use`
 */
trait HasReorder
{
    /**
     * @param TParams $params
     *
     * @return ReorderedCollection<T>
     */
    public function reorder(array $params, ?RequestOptions $opts = null): ReorderedCollection
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        $response = $this->client->getRequestor()->request('PUT', $this->orgPath($orgId, static::RESOURCE . '/reorder'), $params, $opts);

        /** @var ReorderedCollection<T> $reordered */
        $reordered = new ReorderedCollection();
        $reordered->refreshFromWithClass($response->json ?? [], static::RESOURCE_CLASS, $response);
        $reordered->setLastResponse($response);

        return $reordered;
    }
}
