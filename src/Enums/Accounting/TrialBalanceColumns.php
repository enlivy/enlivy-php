<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum TrialBalanceColumns: string
{
    use EnumValues;

    case OPENING_OF_YEAR = 'opening_of_year';
    case PREVIOUS_SUMS = 'previous_sums';
    case PERIOD = 'period';
    case TOTAL_SUMS = 'total_sums';
    case CLOSING = 'closing';
    case OPENING_OF_PERIOD = 'opening_of_period';
}
