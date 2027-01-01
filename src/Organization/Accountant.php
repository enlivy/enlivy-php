<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $user_id
 * @property string $professional_body
 * @property string|null $professional_number
 * @property string $effective_from
 * @property string|null $effective_to
 * @property string|null $created_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $user
 */
class Accountant extends ApiResource
{
    public const ?string OBJECT_NAME = 'accountant';
}
