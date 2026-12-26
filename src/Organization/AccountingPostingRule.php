<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $subject_type
 * @property string $subject_id
 * @property string $role
 * @property string $organization_accounting_account_id
 * @property string|null $created_by_user_id
 * @property string $created_at
 * @property string $updated_at
 */
class AccountingPostingRule extends ApiResource
{
    public const ?string OBJECT_NAME = 'accounting_posting_rule';
}
