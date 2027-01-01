<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $alias
 * @property string $type
 * @property string|null $description
 * @property EnlivyObject|array{} $price_map
 * @property string|null $primary_currency
 * @property string|null $organization_tax_class_id
 * @property EnlivyObject|array{}|null $name_lang_map
 * @property EnlivyObject|array{}|null $description_lang_map
 * @property string|null $unit_code
 * @property EnlivyObject|array{}|null $note_lang_map
 * @property EnlivyObject|array{}|null $invoice_schema_map
 * @property array|null $stripe_product_id_list
 * @property string|null $ean_number
 * @property string|null $upc_number
 * @property bool $is_sold
 * @property string|null $deleted_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_by_user_id
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property mixed $tag_ids
 * @property (EnlivyObject&object{data: mixed})|null $tax_class
 */
class Product extends ApiResource
{
    public const ?string OBJECT_NAME = 'product';
}
