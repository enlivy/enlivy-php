<?php

declare(strict_types=1);

namespace Enlivy\Service\Organization;

use Enlivy\Collection;
use Enlivy\EnlivyObject;
use Enlivy\Organization\Product;
use Enlivy\Service\AbstractService;
use Enlivy\Service\Concern\HasImportColumnDetection;
use Enlivy\Service\Concern\HasImports;
use Enlivy\Service\Concern\HasResumableImports;
use Enlivy\Service\Concern\HasRestore;
use Enlivy\Service\Concern\HasTagging;
use Enlivy\Service\Concern\HasFilters;
use Enlivy\Service\Concern\HasIncludes;
use Enlivy\Util\RequestOptions;

/**
 * @phpstan-type ImportFields array{
 *     job_file: \CURLFile|\CURLStringFile,
 *     start_from_row: int,
 *     end_at_row?: int|null,
 *     dry_run?: bool|null,
 *     match_existing?: bool|null,
 *     decimal_separator?: '.'|','|null,
 *     default_type?: 'digital'|'physical'|'service'|'bonus'|'penalty'|\Enlivy\Enums\Product\Types|null,
 *     default_currency?: string|null,
 *     default_primary_currency?: string|null,
 *     default_organization_tax_class_id?: string|null,
 *     default_is_sold?: bool|null,
 *     create_missing_tags?: bool|null,
 *     tags_separator?: string|null,
 *     field_position_alias?: int|null,
 *     field_position_type?: int|null,
 *     field_position_price?: int|null,
 *     field_position_price_currency?: int|null,
 *     field_position_primary_currency?: int|null,
 *     field_position_tax_class?: int|null,
 *     field_position_ean_number?: int|null,
 *     field_position_upc_number?: int|null,
 *     field_position_is_sold?: int|null,
 *     field_position_unit_code?: int|null,
 *     field_position_cpv_code?: int|null,
 *     field_position_stripe_product_id?: int|null,
 *     field_position_tags?: int|null,
 *     field_position_name?: int|null,
 *     field_position_description?: int|null,
 *     field_position_note?: int|null,
 *     field_position_price_map?: array<string, int>|null,
 *     field_position_name_map?: array<string, int>|null,
 *     field_position_description_map?: array<string, int>|null,
 *     field_position_note_map?: array<string, int>|null,
 *     organization_id?: string|null,
 * }
 */
class ProductService extends AbstractService
{
    use HasRestore;
    use HasTagging;
    /** @use HasImports<ImportFields> */
    use HasImports;
    use HasResumableImports;
    use HasImportColumnDetection;
    use HasIncludes;
    use HasFilters;

    protected const string RESOURCE = 'products';
    protected const ?string RESOURCE_CLASS = Product::class;

    public const array AVAILABLE_INCLUDES = [
        'organization',
        'deleted_by_user',
        'tag_ids',
        'tax_class',
    ];

    public const array AVAILABLE_FILTERS = [
        'is_sold',
        'name',
        'description',
    ];

    /**
     * @param array{
     *     deleted?: -1|0|1,
     *     ids?: string|array<string>,
     *     name?: string,
     *     description?: string,
     *     q_in?: string|array<string>,
     *     q?: string,
     *     is_sold?: bool,
     *     limit?: int,
     *     page?: int,
     *     order_by?: string,
     *     order?: 'asc'|'desc',
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     * @return Collection<Product>
     */
    public function list(array $params = [], ?RequestOptions $opts = null): Collection
    {
        $this->validateIncludes($params);
        $this->validateFilters($params);
        $orgId = $this->resolveOrganizationId($params, $opts);

        /** @var Collection<Product> */
        return $this->requestCollection('GET', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /** @param array{include?: string|array<value-of<self::AVAILABLE_INCLUDES>>, organization_id?: string|null} $params */
    public function retrieve(string $id, array $params = [], ?RequestOptions $opts = null): Product
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Product */
        return $this->request('GET', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /**
     * @param array{
     *     type: 'digital'|'physical'|'service'|'bonus'|'penalty'|\Enlivy\Enums\Product\Types,
     *     price_map: array<string, mixed>,
     *     alias?: string|null,
     *     description?: string|null,
     *     organization_tax_class_id?: string|null,
     *     name_lang_map?: array<string, string>,
     *     description_lang_map?: array<string, mixed>,
     *     unit_code?: string|null,
     *     note_lang_map?: array<string, mixed>,
     *     invoice_schema_map?: array{classification_identifier_cpv?: string|null}|null,
     *     stripe_product_id_list?: array<string>|null,
     *     primary_currency?: string,
     *     ean_number?: string|null,
     *     upc_number?: string|null,
     *     is_sold?: bool,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params What to send:
     * - `price_map`: the price in each currency, such as `['EUR' => 150.00]`, with two decimals at most
     */
    public function create(array $params, ?RequestOptions $opts = null): Product
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Product */
        return $this->request('POST', $this->orgPath($orgId, self::RESOURCE), $params, $opts);
    }

    /**
     * @param array{
     *     alias?: string|null,
     *     description?: string|null,
     *     type?: 'digital'|'physical'|'service'|'bonus'|'penalty'|\Enlivy\Enums\Product\Types,
     *     price_map?: array<string, mixed>,
     *     organization_tax_class_id?: string|null,
     *     name_lang_map?: array<string, string>,
     *     description_lang_map?: array<string, mixed>,
     *     unit_code?: string|null,
     *     note_lang_map?: array<string, mixed>,
     *     invoice_schema_map?: array{classification_identifier_cpv?: string|null}|null,
     *     stripe_product_id_list?: array<string>|null,
     *     primary_currency?: string,
     *     ean_number?: string|null,
     *     upc_number?: string|null,
     *     is_sold?: bool,
     *     include?: string|array<value-of<self::AVAILABLE_INCLUDES>>,
     *     organization_id?: string|null,
     * } $params
     */
    public function update(string $id, array $params, ?RequestOptions $opts = null): Product
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        /** @var Product */
        return $this->request('PUT', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts);
    }

    /** @param array{organization_id?: string|null} $params */
    public function delete(string $id, array $params = [], ?RequestOptions $opts = null): EnlivyObject
    {
        $this->validateIncludes($params);
        $orgId = $this->resolveOrganizationId($params, $opts);
        return $this->request('DELETE', $this->orgPath($orgId, self::RESOURCE . "/{$this->segment($id)}"), $params, $opts, EnlivyObject::class);
    }
}
