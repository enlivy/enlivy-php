<?php

declare(strict_types=1);

namespace Enlivy\Organization;

use Enlivy\ApiResource;
use Enlivy\EnlivyObject;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $organization_accounting_entry_id
 * @property string $organization_accounting_account_id
 * @property string $side
 * @property string $amount
 * @property string $currency
 * @property string|null $source_amount
 * @property string|null $source_currency
 * @property string|null $applied_exchange_rate
 * @property string|null $applied_exchange_rate_provider
 * @property string|null $applied_exchange_rate_effective_date
 * @property string|null $partner_organization_user_id
 * @property string|null $open_item_organization_accounting_entry_id
 * @property string|null $organization_tax_event_id
 * @property string|null $organization_project_id
 * @property string|null $due_date
 * @property string|null $description
 * @property int $order
 * @property int $article
 * @property (EnlivyObject&object{data: mixed})|null $organization_accounting_account
 */
class AccountingEntryLine extends ApiResource
{
    public const ?string OBJECT_NAME = 'accounting_entry_line';
}
