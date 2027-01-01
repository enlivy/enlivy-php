<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string|null $organization_id
 * @property string|null $organization_bank_transaction_cost_type_id
 * @property EnlivyObject|array{}|null $title_lang_map
 * @property EnlivyObject|array{}|null $description_lang_map
 * @property bool $connection_required
 * @property array|null $connection_types
 * @property string|null $deleted_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 * @property mixed $tag_ids
 */
class BankTransactionCostType extends ApiResource
{
    public const ?string OBJECT_NAME = 'bank_transaction_cost_type';
}
