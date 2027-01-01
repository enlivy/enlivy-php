<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string|null $organization_id
 * @property string $country_code
 * @property string $chart
 * @property string $code
 * @property string|null $parent_organization_accounting_account_id
 * @property EnlivyObject|array{} $name_lang_map
 * @property string $kind
 * @property bool $is_postable
 * @property string|null $control_of
 * @property bool $is_revalued_at_closing_rate
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property (EnlivyObject&object{data: mixed})|null $parent_organization_accounting_account
 */
class AccountingAccount extends ApiResource
{
    public const ?string OBJECT_NAME = 'accounting_account';
}
