<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum FinancialStatementSizeClasses: string
{
    use EnumValues;

    case MICRO = 'micro';
    case SMALL = 'small';
    case MEDIUM_OR_LARGE = 'medium_or_large';
}
