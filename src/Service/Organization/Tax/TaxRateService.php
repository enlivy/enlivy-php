<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization\Tax;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Connection;
use Enlivy\Organization\TaxRate;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

class TaxRateService extends AbstractService
{
    use HasRestore;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'tax-rates';
    protected const ?string RESOURCE_CLASS = TaxRate::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'organization_tax_class',
        'locations',
    ];

    public const array AVAILABLE_FILTERS = [
        'organization_tax_class_id',
        'has_eu_vat_properties',
    ];

    public const array CONNECTION_FILTERS = [
        'liveness',
        'entity',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     has_eu_vat_properties?: bool,
     *     organization_tax_class_id?: string,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<TaxRate>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<TaxRate> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): TaxRate
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxRate */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     organization_tax_class_id: string,
     *     rate: int|float|string,
     *     has_eu_vat_properties: bool,
     *     is_compound: bool,
     *     is_inclusive: bool,
     *     name?: string|null,
     *     name_lang_map?: array<string, mixed>|null,
     *     display_name?: string|null,
     *     display_name_lang_map?: array<string, mixed>|null,
     *     has_locations?: bool,
     *     is_business_entity?: bool|null,
     *     is_eu_vat_registered?: bool|null,
     *     eu_vat_class?: 'AE'|'E'|'S'|'Z'|'G'|'O'|'K'|'L'|'M'|'B'|\Enlivy\Enums\Tax\EuVatClasses|null,
     *     is_vat_exempt?: bool|null,
     *     vatex_code?: value-of<\Enlivy\Enums\Tax\PeppolVatexCodes>|\Enlivy\Enums\Tax\PeppolVatexCodes|null,
     *     priority?: int,
     *     locations?: array<array{
     *         country_code?: string,
     *         iso_3166?: string|null,
     *         zip_code?: string|null,
     *     }>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `rate`: a percentage: 19 for 19%
     * In some cases:
     * - `name` is required without `name_lang_map`
     * - `name_lang_map` is required without `name`
     * - `vatex_code` is required when `is_vat_exempt` is `true`
     * - `locations.*.iso_3166` is a subdivision of `country_code`
     */
    public function create(array $params, ?RequestOptions $opts = null): TaxRate
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxRate */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     organization_tax_class_id?: string,
     *     name?: string,
     *     name_lang_map?: array<string, mixed>|null,
     *     display_name?: string|null,
     *     display_name_lang_map?: array<string, mixed>|null,
     *     rate?: int|float|string,
     *     has_locations?: bool,
     *     is_business_entity?: bool|null,
     *     is_eu_vat_registered?: bool|null,
     *     has_eu_vat_properties?: bool,
     *     eu_vat_class?: 'AE'|'E'|'S'|'Z'|'G'|'O'|'K'|'L'|'M'|'B'|\Enlivy\Enums\Tax\EuVatClasses|null,
     *     is_vat_exempt?: bool|null,
     *     vatex_code?: value-of<\Enlivy\Enums\Tax\PeppolVatexCodes>|\Enlivy\Enums\Tax\PeppolVatexCodes|null,
     *     is_compound?: bool,
     *     is_inclusive?: bool,
     *     priority?: int,
     *     locations?: array<array{
     *         id?: string,
     *         _deleted?: bool,
     *         country_code?: string,
     *         iso_3166?: string|null,
     *         zip_code?: string|null,
     *     }>,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params Rows already stored:
     * - `locations`: a row with the `id` of a stored one changes it, one without `id` is added beside the stored ones,
     *   and one with `id` and `_deleted` is removed. What you leave out stays
     * In some cases:
     * - `locations.*.id` is required when `_deleted` is `true`
     * - `locations.*.iso_3166` is a subdivision of `country_code`
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): TaxRate
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var TaxRate */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }

    /**
     * List every entity that still references this tax rate.
     *
     * Each row carries the referencing entity under `item` plus its `liveness`. Facet counts per
     * entity live in the response `meta.connections`, reachable with `getMeta()`.
     *
     * Parameters:
     * - `entity` (array) - Narrow to these kinds: invoice, receipt
     * - `liveness` (string) - live, historical or trashed
     * - `limit` (int) - Page size
     * - `page` (int) - Page number
     *
     * @param array{
     *     liveness?: 'live'|'historical'|'trashed'|\Enlivy\Enums\Organization\ConnectionLiveness,
     *     entity?: array<'invoice'|'receipt'>,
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
}
