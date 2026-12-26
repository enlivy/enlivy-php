<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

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
 * @property string $created_at
 * @property string $updated_at
 */
class AccountingPeriod extends ApiResource
{
    public const ?string OBJECT_NAME = 'accounting_period';
}
