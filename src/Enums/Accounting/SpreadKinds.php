<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum SpreadKinds: string
{
    use EnumValues;

    case DEPRECIATION = 'depreciation';
    case PREPAID_EXPENSE = 'prepaid_expense';
    case DEFERRED_INCOME = 'deferred_income';
}
