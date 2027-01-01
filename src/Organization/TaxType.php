<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property EnlivyObject|array{} $name_lang_map
 * @property string $alias
 * @property EnlivyObject|array{}|null $note_lang_map
 * @property bool $is_active
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization
 */
class TaxType extends ApiResource
{
    public const ?string OBJECT_NAME = 'tax_type';
}
