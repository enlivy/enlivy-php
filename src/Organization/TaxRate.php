<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string|null $organization_id
 * @property string $organization_tax_class_id
 * @property string|null $seller_country_code
 * @property string $name
 * @property EnlivyObject|array{}|null $name_lang_map
 * @property string $display_name
 * @property EnlivyObject|array{}|null $display_name_lang_map
 * @property string|null $retired_at
 * @property EnlivyObject|array{}|null $retired_reason_lang_map
 * @property string|null $retired_by_user_id
 * @property float $rate
 * @property bool $has_locations
 * @property bool|null $is_business_entity
 * @property bool|null $is_eu_vat_registered
 * @property bool|null $has_eu_vat_properties
 * @property string|null $eu_vat_class
 * @property bool|null $is_vat_exempt
 * @property string|null $vatex_code
 * @property bool $is_compound
 * @property bool $is_inclusive
 * @property int $priority
 * @property string|null $stripe_tax_rate_id
 * @property string|null $auto_imported_from
 * @property string|null $auto_imported_hash
 * @property string|null $applies_under
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property (EnlivyObject&object{data: mixed})|null $locations
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property (EnlivyObject&object{data: mixed})|null $organization_tax_class
 */
class TaxRate extends ApiResource
{
    public const ?string OBJECT_NAME = 'tax_rate';
}
