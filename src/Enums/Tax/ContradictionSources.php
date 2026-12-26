<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum ContradictionSources: string
{
    use EnumValues;

    case ACCOUNTS_MOVED = 'accounts_moved';
    case OVERDUE_ITEMS = 'overdue_items';
    case MEAL_VOUCHERS = 'meal_vouchers';
    case NONRESIDENT_SERVICES = 'nonresident_services';
    case EMPLOYEES_AT_YEAR_END = 'employees_at_year_end';
    case ACTIVITY_CODE = 'activity_code';
}
