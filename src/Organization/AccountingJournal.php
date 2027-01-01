<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $code
 * @property string $name
 * @property string $kind
 * @property string $number_format
 * @property string|null $created_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization
 */
class AccountingJournal extends ApiResource
{
    public const ?string OBJECT_NAME = 'accounting_journal';
}
