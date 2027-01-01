<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $start_date
 * @property string $end_date
 * @property string|null $takeover_date
 * @property string $bookkeeping_method
 * @property string $chart
 * @property string $reversal_method
 * @property string|null $created_by_user_id
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class AccountingFiscalYear extends ApiResource
{
    public const ?string OBJECT_NAME = 'accounting_fiscal_year';
}
