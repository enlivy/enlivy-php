<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Tax;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Connection;
use Enlivy\Organization\TaxClass;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class TaxClassService extends AbstractService
{
    use HasRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'tax-classes';
    protected const ?string RESOURCE_CLASS = TaxClass::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'tax_rates_overview',
        'eu_consumer_rates',
    ];

    // eu_consumer_rates is answered by retrieve() alone
    public const array LIST_INCLUDES = [
        'organization',
        'tax_rates_overview',
    ];

    public const array AVAILABLE_FILTERS = [
        'name',
        'description',
        'retired',
    ];

    public const array CONNECTION_FILTERS = [
        'liveness',
        'entity',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     name?: string,
     *     description?: string,
     *     retired?: bool,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::LIST_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<TaxClass>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<TaxClass> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): TaxClass
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxClass */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     name_lang_map: array<string, mixed>,
     *     description_lang_map?: array<string, mixed>,
     *     display_name?: string|null,
     *     display_name_lang_map?: array<string, mixed>|null,
     *     tax_category?: value-of<\Enlivy\Enums\Tax\ProductTaxCategories>|\Enlivy\Enums\Tax\ProductTaxCategories|null,
     *     include?: string|array<value-of<self::LIST_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function create(array $params, ?RequestOptions $opts = null): TaxClass
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxClass */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     name_lang_map?: array<string, mixed>,
     *     description_lang_map?: array<string, mixed>,
     *     display_name?: string|null,
     *     display_name_lang_map?: array<string, mixed>|null,
     *     tax_category?: value-of<\Enlivy\Enums\Tax\ProductTaxCategories>|\Enlivy\Enums\Tax\ProductTaxCategories|null,
     *     include?: string|array<value-of<self::LIST_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): TaxClass
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxClass */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * List every entity that still references this tax class.
     *
     * Each row carries the referencing entity under `item` plus its `liveness`. Facet counts per
     * entity live in the response `meta.connections`, reachable with `getMeta()`.
     *
     * Parameters:
     * - `entity` (array) - Narrow to these kinds: product, billing_schedule, proposal,
     *   billing_package, invoice, receipt
     * - `liveness` (string) - live, historical or trashed
     * - `limit` (int) - Page size
     * - `page` (int) - Page number
     *
     * @param array{
     *     liveness?: 'live'|'historical'|'trashed'|\Enlivy\Enums\Organization\ConnectionLiveness,
     *     entity?: array<'product'|'billing_schedule'|'proposal'|'billing_package'|'invoice'|'receipt'>,
     *     limit?: int,
     *     page?: int,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<Connection>
     */
    public function connections(string $id, array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateFilters($params, self::CONNECTION_FILTERS);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Connection> */
        return $this->requestCollection(
            'GET',
            $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/connections"),
            $params,
            $opts,
            Connection::class,
        );
    }

    /**
     * Retire a tax class, keeping the documents that already name it.
     *
     * Refused while any live entity still references it; read `connections()` first to see what.
     *
     * @param array{
     *     retired_reason_lang_map?: array<string, mixed>|null,
     *     include?: string|array<value-of<self::LIST_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function retire(string $id, array $params = [], ?RequestOptions $opts = null): TaxClass
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxClass */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/retire"), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::LIST_INCLUDES>>, organization_id?: string|null} $params */
    public function unretire(string $id, array $params = [], ?RequestOptions $opts = null): TaxClass
    {
        $this->validateIncludes($params, self::LIST_INCLUDES);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var TaxClass */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}/unretire"), $params, $opts);
    }
}
