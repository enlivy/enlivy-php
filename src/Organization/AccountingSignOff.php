<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_accounting_period_id
 * @property string $organization_accountant_id
 * @property string $signed_by_user_id
 * @property string $content_hash
 * @property array $failing_checks
 * @property string $signed_at
 * @property string|null $withdrawn_at
 * @property string|null $withdrawn_by_user_id
 * @property string|null $withdrawal_reason
 * @property string $created_at
 */
class AccountingSignOff extends ApiResource
{
    public const ?string OBJECT_NAME = 'accounting_sign_off';
}
