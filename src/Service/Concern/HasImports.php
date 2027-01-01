<?php

declare(strict_types=1);

namespace Enlivy\Service\Concern;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Util\RequestOptions;

/**
 * @internal
 *
 * @template TParams of array<string, mixed> The fields, which each service states on its `@use`
 */
trait HasImports
{
    public const array IMPORT_INCLUDES = ['organization', 'user'];

    /**
     * @param TParams $params
     */
    public function importCreate(array $params, ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('POST', $this->orgPath($orgId, static::RESOURCE . '/imports'), $params, $opts, EnlivyObject::class);
    }

    /**
     * @param array{
     *     ids?: string|array<string>,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::IMPORT_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<EnlivyObject>
     */
    public function importList(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params, []);
        $this->validateIncludes($params, self::IMPORT_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->requestCollection('GET', $this->orgPath($orgId, static::RESOURCE . '/imports'), $params, $opts, EnlivyObject::class);
    }

    /** @param array{organization_id?: string|null} $params */
    public function importRetrieve(string $importId, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $orgId = $this->resolveOrganizationId($params, $opts);

        return $this->request('GET', $this->orgPath($orgId, static::RESOURCE . "/imports/{$this->segment($importId)}"), $params, $opts, EnlivyObject::class);
    }
}
