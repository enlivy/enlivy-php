<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string|null $organization_id
 * @property EnlivyObject|array{}|null $name_lang_map
 * @property EnlivyObject|array{}|null $description_lang_map
 * @property string $display_name
 * @property EnlivyObject|array{}|null $display_name_lang_map
 * @property string|null $tax_category
 * @property string|null $auto_imported_from
 * @property string|null $auto_imported_hash
 * @property string|null $retired_at
 * @property EnlivyObject|array{}|null $retired_reason_lang_map
 * @property string|null $retired_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $deleted_by_user_id
 * @property mixed $eu_consumer_rates
 * @property (EnlivyObject&object{data: mixed})|null $organization
 * @property mixed $tax_rates_overview
 */
class TaxClass extends ApiResource
{
    public const ?string OBJECT_NAME = 'tax_class';
}
