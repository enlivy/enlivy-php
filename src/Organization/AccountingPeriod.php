<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_accounting_fiscal_year_id
 * @property string $period_start
 * @property string $period_end
 * @property string $status
 * @property string|null $closed_at
 * @property string|null $closed_by_user_id
 * @property string|null $reopened_at
 * @property string|null $reopened_by_user_id
 * @property string|null $content_hash
 * @property string|null $created_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $organization_accounting_fiscal_year
 * @property (EnlivyObject&object{data: mixed})|null $sign_offs
 */
class AccountingPeriod extends ApiResource
{
    public const ?string OBJECT_NAME = 'accounting_period';
}
