<?php

declare(strict_types=1);

namespace Enlivy\Enums\Engagement;

use Enlivy\Enums\Concern\EnumValues;

enum ListRuleRelations: string
{
    use EnumValues;

    case INVOICES = 'invoices';
    case BILLING_SCHEDULES = 'billing_schedules';
    case PROPOSALS = 'proposals';
}
